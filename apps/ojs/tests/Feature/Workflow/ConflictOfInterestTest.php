<?php

namespace Tests\Feature\Workflow;

use App\Models\Issue;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\User;

/** People who have a hand in a submission from two sides. */
final class ConflictOfInterestTest extends WorkflowTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->submit();
        $this->as($this->editor)->decide(DecisionType::SendToReview)->assertCreated();
    }

    public function test_nobody_makes_themselves_the_editor_of_what_they_wrote_or_review(): void
    {
        $this->ask($this->reviewer);

        foreach ([$this->author, $this->reviewer] as $person) {
            $this->makeManager($person);
            $groups = collect($this->as($person)->getJson($this->to('participants'))->assertOk()->json('meta.userGroups'));

            foreach ($groups->pluck('id') as $groupId) {
                $this->postJson($this->to('participants'), ['userGroupId' => $groupId, 'userId' => $person->id])->assertUnprocessable();
                $this->getJson($this->to("participantCandidates?userGroupId=$groupId&search={$person->username}"))->assertOk()->assertJsonMissing(['username' => $person->username]);
            }

            $this->getJson($this->to())->assertJsonPath('data.can.viewAuthors', $person->is($this->author));
        }

        // Another manager can put them in charge.
        $this->as($this->manager)->postJson($this->to('participants'), [
            'userGroupId' => $this->group('default.groups.name.manager')->id, 'userId' => $this->author->id,
        ])->assertCreated();
    }

    public function test_an_author_who_manages_the_journal_remains_the_author(): void
    {
        $this->ask($this->reviewer);
        $this->makeManager($this->author);
        $this->as($this->manager)->postJson($this->to('participants'), [
            'userGroupId' => $this->group('default.groups.name.author')->id, 'userId' => $this->person('Cora', 'Second', 'default.groups.name.author')->id,
        ])->assertCreated();

        $own = StageAssignment::query()->where('user_id', $this->author->id)->sole();
        $this->as($this->author)->deleteJson($this->to("participants/$own->id"))->assertForbidden();

        // Giving up the role in the journal changes nothing either.
        $this->author->memberships()->where('user_group_id', $this->group('default.groups.name.author')->id)->update(['date_end' => now()->subDay()]);
        $this->getJson($this->to('reviewAssignments'))->assertForbidden();
        $this->getJson($this->to('activity'))->assertOk();
        $this->getJson($this->to('possibleDecisions'))->assertOk()->assertJsonPath('data', []);
    }

    public function test_an_anonymous_reviewer_who_manages_the_journal_remains_one(): void
    {
        $review = $this->ask($this->reviewer);
        $this->review($review);
        $this->as($this->editor)->decide(DecisionType::NewReviewRound)->assertCreated();
        $second = $this->ask($this->reviewer);
        $this->as($this->reviewer)->postJson($this->url("me/reviewAssignments/$second->id/decline"), ['privacyConsent' => true, 'message' => ['subject' => 'No', 'body' => '<p>No time</p>']])->assertOk();
        $this->makeManager($this->reviewer);

        $lists = ['participants', 'publications/'.$this->submission->refresh()->current_publication_id, 'files', 'activity', 'possibleDecisions'];
        foreach ($lists as $path) {
            $this->getJson($this->to($path));
        }

        $this->reviewer->memberships()->where('user_group_id', $this->group('default.groups.name.externalReviewer')->id)->update(['date_end' => now()->subDay()]);
        foreach ($lists as $path) {
            $this->getJson($this->to($path));
        }
        $this->getJson($this->to())->assertOk()->assertJsonPath('data.can.viewAuthors', false);

        // Editors can use placeholders in what they write, but the answer must not name the authors.
        $this->postJson($this->to('tasks'), [
            'stage' => 'review', 'type' => 'discussion', 'title' => 'Who?', 'text' => '<p>{$authors}</p>', 'participantIds' => [$this->reviewer->id, $this->editor->id],
        ])->assertCreated();
    }

    public function test_an_anonymous_reviewer_who_is_assigned_as_an_editor_does_not_learn_the_authors(): void
    {
        $this->ask($this->reviewer);
        $group = $this->group('default.groups.name.sectionEditor');
        $this->reviewer->memberships()->create(['user_group_id' => $group->id, 'date_start' => now()]);
        $this->as($this->manager)->postJson($this->to('participants'), ['userGroupId' => $group->id, 'userId' => $this->reviewer->id])->assertCreated();

        $publication = 'publications/'.$this->submission->refresh()->current_publication_id;
        $this->as($this->reviewer)->getJson($this->to())->assertOk()
            ->assertJsonPath('data.can.viewAuthors', false)->assertJsonPath('data.can.viewWorkflow', true)->assertJsonPath('data.authorsShort', null);
        $this->getJson($this->to("$publication/contributors"))->assertForbidden();

        // Every answer is checked for the names, see WorkflowTestCase.
        foreach (['participants', $publication] as $path) {
            $this->getJson($this->to($path))->assertOk();
        }
        foreach (['files', 'activity', 'possibleDecisions', 'reviewRounds', 'reviewAssignments', 'tasks?stage=review'] as $path) {
            $this->getJson($this->to($path));
        }
    }

    public function test_a_future_issue_does_not_name_the_authors_to_an_anonymous_reviewer(): void
    {
        $this->ask($this->reviewer);
        $issue = Issue::factory()->for($this->journal)->create(['published' => false, 'date_published' => null]);
        $this->submission->refresh()->currentPublication->forceFill(['issue_id' => $issue->id, 'status' => PublicationStatus::Scheduled])->save();

        $this->as($this->editor)->getJson($this->url("issues/$issue->id/contents"))->assertOk()->assertJsonPath('data.sections.0.articles.0.authorsShort', 'Vexley');
        $this->makeManager($this->reviewer);
        $this->as($this->reviewer)->getJson($this->url("issues/$issue->id/contents"))->assertOk()->assertJsonPath('data.sections.0.articles.0.authorsShort', null);
    }

    public function test_the_history_does_not_name_a_reviewer_who_was_unassigned(): void
    {
        $review = $this->ask($this->reviewer);
        $this->as($this->reviewer)->postJson($this->url("me/reviewAssignments/$review->id/decline"), ['privacyConsent' => true, 'message' => ['subject' => 'No', 'body' => '<p>No time</p>']])->assertOk();
        $this->as($this->editor)->postJson($this->to("reviewAssignments/$review->id/resend"), ['responseDueDate' => today()->addWeek()->toDateString(), 'dueDate' => today()->addWeeks(2)->toDateString()])->assertOk();
        $this->postJson($this->to("reviewAssignments/$review->id/unassign"))->assertSuccessful();
        $this->assertModelMissing($review);

        $this->makeManager($this->author);
        $entries = collect($this->as($this->author)->getJson($this->to('activity?perPage=100'))->assertOk()->json('data'));
        $this->assertNotEmpty($entries);
        // Those of the editors are still theirs.
        $this->assertStringContainsString('Deskman', $entries->toJson());
        foreach ($entries->where('kind', 'event')->pluck('id') as $id) {
            $this->getJson($this->to("activity/events/$id/changes"));
        }
    }

    public function test_a_review_that_was_handed_in_stays_as_anonymous_as_it_was(): void
    {
        $review = $this->ask($this->reviewer);
        $this->review($review);
        $url = $this->to("reviewAssignments/$review->id");
        $this->as($this->editor)->postJson("$url/confirm")->assertOk();

        foreach (['open', 'anonymous'] as $method) {
            $this->patchJson($url, ['reviewMethod' => $method])->assertConflict()->assertJsonPath('code', 'review_submitted');
        }
        $this->assertSame(ReviewMethod::DoubleAnonymous, $review->refresh()->review_method);
        $this->as($this->author)->getJson($this->to('reviews'))->assertOk()->assertJsonPath('data', []);

        // The other way round nobody learns anything.
        $review->forceFill(['review_method' => ReviewMethod::Open])->save();
        $this->as($this->editor)->patchJson($url, ['reviewMethod' => 'anonymous'])->assertOk();
    }

    private function makeManager(User $user): void
    {
        $user->memberships()->create(['user_group_id' => $this->group('default.groups.name.manager')->id, 'date_start' => now()]);
    }
}
