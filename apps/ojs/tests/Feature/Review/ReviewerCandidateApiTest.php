<?php

namespace Tests\Feature\Review;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

final class ReviewerCandidateApiTest extends ReviewTestCase
{
    private string $candidates;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond();
        $this->candidates = "$this->url/reviewerCandidates?reviewRoundId={$this->round->id}";
    }

    public function test_the_reviewers_come_with_their_statistics(): void
    {
        $busy = $this->reviewer('Busy', 'busy@example.org');
        $new = $this->reviewer('Unused', 'unused@example.org');
        $this->past($busy, ['date_notified' => now()->subDays(20), 'date_completed' => now()->subDays(10), 'quality' => 4]);
        $this->past($busy, ['date_notified' => now()->subDays(20), 'date_completed' => now()->subDays(14), 'quality' => 5]);
        $this->past($busy, ['declined' => true]);
        $this->past($busy, ['cancelled' => true]);
        $this->past($busy, ['date_assigned' => now()->subDays(2)]);
        $this->userWithRole(Role::Reader, $this->journal);

        $data = $this->getJson($this->candidates)->assertOk()->assertJsonCount(2, 'data')->json('data');

        $this->assertSame([$busy->id, $new->id], array_column($data, 'id'));
        $this->assertEquals([
            'activeReviews' => 1, 'completedReviews' => 2, 'declinedReviews' => 1, 'cancelledReviews' => 1,
            'averageDaysToComplete' => 8, 'averageRating' => 4.5, 'lastAssignedAt' => now()->subDays(2)->toIso8601String(),
        ], $data[0]['statistics']);
        $this->assertSame(0, $data[1]['statistics']['completedReviews']);
        $this->assertNull($data[1]['statistics']['averageRating']);
    }

    public function test_the_statistics_can_be_those_of_the_journal_only(): void
    {
        $reviewer = $this->reviewer();
        ReviewAssignment::factory()->create(['reviewer_id' => $reviewer->id, 'date_completed' => now()]);

        $this->getJson($this->candidates)->assertJsonPath('data.0.statistics.completedReviews', 1);
        Site::current()->update(['disable_shared_reviewer_statistics' => true]);
        $this->getJson($this->candidates)->assertJsonPath('data.0.statistics.completedReviews', 0);
    }

    public function test_filters(): void
    {
        $good = $this->reviewer('Good', 'good@example.org');
        $slow = $this->reviewer('Slow', 'slow@example.org');
        $new = $this->reviewer('Fresh', 'fresh@example.org');
        $this->past($good, ['date_assigned' => now()->subDays(30), 'date_notified' => now()->subDays(30), 'date_completed' => now()->subDays(25), 'quality' => 5]);
        $this->past($slow, ['date_assigned' => now()->subDays(5), 'date_notified' => now()->subDays(90), 'date_completed' => now()->subDays(5), 'quality' => 2]);
        $this->past($slow, ['date_assigned' => now()->subDays(5)]);
        $filters = [
            'ratingFrom=4' => [$good],
            'completedFrom=1' => [$good, $slow],
            'activeFrom=1' => [$slow],
            'activeTo=0' => [$good, $new],
            'averageDaysTo=10' => [$good],
            'daysSinceAssignedFrom=30' => [$good],
            'daysSinceAssignedFrom=31' => [],
            'daysSinceAssignedTo=5' => [$slow],
            'daysSinceAssignedTo=4' => [],
            'search=good' => [$good],
            'search=rita%20slow' => [$slow],
            'search=%25' => [],
        ];

        foreach ($filters as $filter => $expected) {
            $this->assertEqualsCanonicalizing(
                array_map(fn (User $user) => $user->id, $expected),
                $this->getJson("$this->candidates&$filter")->assertOk()->json('data.*.id'),
                $filter,
            );
        }

        $this->getJson("$this->candidates&ratingFrom=x")->assertJsonValidationErrors('ratingFrom');
        $this->getJson("$this->url/reviewerCandidates")->assertJsonValidationErrors('reviewRoundId');
    }

    public function test_only_who_may_see_addresses_can_search_for_them(): void
    {
        $reviewer = $this->reviewer('Hidden', 'secret-address@example.org');

        $this->getJson("$this->candidates&search=secret-address")->assertJsonCount(0, 'data');
        $this->getJson($this->candidates)->assertJsonPath('data.0.id', $reviewer->id)->assertJsonMissingPath('data.0.email');
        $this->actAs($this->userWithRole(Role::Manager, $this->journal));
        $this->getJson("$this->candidates&search=secret-address")->assertJsonPath('data.0.id', $reviewer->id)
            ->assertJsonPath('data.0.email', 'secret-address@example.org');
    }

    public function test_what_an_editor_should_know_before_asking(): void
    {
        $contributor = Contributor::query()->firstOrFail();
        Affiliation::factory()->create(['author_id' => $contributor->id, 'name' => ['en' => 'University of Moss'], 'ror' => null]);
        $new = $this->reviewer('Newcomer', 'newcomer@example.org');
        $colleague = $this->reviewer('Colleague', 'colleague@example.org');
        $colleague->update(['affiliation' => ['en' => ' university of moss']]);
        $manager = $this->reviewer('Manager', 'manager@example.org');
        $this->giveRole($manager, Role::Manager, $this->journal);
        $again = $this->reviewer('Again', 'again@example.org');
        $this->submitted(reviewer: $again);
        $second = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 2]);
        $this->review(['review_round_id' => $second->id, 'round' => 2], $new);

        $data = collect($this->getJson("$this->url/reviewerCandidates?reviewRoundId=$second->id")->assertOk()->json('data'));

        $this->assertSame($again->id, $data[0]['id']);
        $this->assertTrue($data[0]['reviewedPreviousRound']);
        $by = $data->keyBy('id');
        $this->assertTrue($by[$new->id]['isAssigned']);
        $this->assertTrue($by[$colleague->id]['sharesAffiliation']);
        $this->assertTrue($by[$manager->id]['knowsAuthors']);
        $this->assertSame([false, false, false], array_values(array_intersect_key($by[$again->id], array_flip(['isAssigned', 'knowsAuthors', 'sharesAffiliation']))));
    }

    public function test_the_list_needs_no_more_queries_when_it_is_longer(): void
    {
        $this->reviewer();
        $this->assertSameQueries($this->candidates, fn () => array_map(fn (int $i) => $this->reviewer("Number $i", "number$i@example.org"), range(1, 5)));
    }

    public function test_others_of_the_journal_can_become_reviewers(): void
    {
        $this->reviewer();
        $reader = $this->userWithRole(Role::Reader, $this->journal);
        $elsewhere = $this->userWithRole(Role::Reader, Journal::factory()->create());
        $group = $this->giveRole($this->reviewer('Second', 'second@example.org'), Role::Reviewer, $this->journal);
        $add = fn (User $user) => $this->postJson("$this->url/reviewerCandidates", ['reviewRoundId' => $this->round->id, 'userId' => $user->id, 'userGroupId' => $group->id]);

        $ids = $this->getJson("$this->candidates&pool=others")->assertOk()->json('data.*.id');
        $this->assertContains($reader->id, $ids);
        $this->assertNotContains($elsewhere->id, $ids);

        $add($reader)->assertCreated()->assertJsonPath('data.id', $reader->id)->assertJsonPath('data.isAssigned', false);
        $add($reader)->assertConflict();
        // Nobody can find out who has an account on the site.
        $add($elsewhere)->assertJsonValidationErrors('userId');
        ReviewerSuggestion::factory()->create(['submission_id' => $this->submission->id, 'email' => $elsewhere->email]);
        $add($elsewhere)->assertCreated();
        $this->postJson("$this->url/reviewerCandidates", ['reviewRoundId' => $this->round->id, 'userId' => $reader->id, 'userGroupId' => $this->giveRole($reader, Role::Manager, $this->journal)->id])
            ->assertJsonValidationErrors('userGroupId');
    }

    public function test_a_new_person_becomes_a_reviewer(): void
    {
        $group = $this->giveRole($this->reviewer(), Role::Reviewer, $this->journal);
        $person = [
            'reviewRoundId' => $this->round->id, 'userGroupId' => $group->id, 'email' => 'new@example.org', 'username' => 'newcomer',
            'givenName' => ['en' => 'Nora'], 'familyName' => ['en' => 'New'], 'interests' => ['moss'],
        ];

        $this->postJson("$this->url/reviewerCandidates", [...$person, 'email' => 'reviewer@example.org'])->assertJsonValidationErrors('email');
        $this->postJson("$this->url/reviewerCandidates", [...$person, 'givenName' => null])->assertJsonValidationErrors('givenName');
        $id = $this->postJson("$this->url/reviewerCandidates", $person)->assertCreated()
            ->assertJsonPath('data.name', 'Nora New')->assertJsonPath('data.interests', ['moss'])->json('data.id');

        $this->assertCount(1, $this->sentMail('new@example.org'));
        $this->postJson("$this->url/reviewAssignments", ['reviewRoundId' => $this->round->id, 'reviewerId' => $id])->assertCreated();
        $this->assertCount(2, $this->sentMail('new@example.org'));

        $this->postJson("$this->url/reviewerCandidates", [...$person, 'email' => 'quiet@example.org', 'username' => 'quiet', 'notify' => false])->assertCreated();
        $this->assertCount(0, $this->sentMail('quiet@example.org'));
    }

    public function test_a_username_is_suggested_for_a_new_person(): void
    {
        $url = "$this->url/reviewerCandidates/usernameSuggestion?givenName=Nora&familyName=New";

        $this->assertNotEmpty($this->getJson($url)->assertOk()->json('data.username'));
        $this->actAs($this->reviewer());
        $this->getJson($url)->assertForbidden();
    }

    /** @param array<string, mixed> $attributes */
    private function past(User $reviewer, array $attributes): void
    {
        $submission = Submission::factory()->create(['context_id' => $this->journal->id]);
        ReviewAssignment::factory()->create([
            'review_round_id' => ReviewRound::factory()->create(['submission_id' => $submission->id])->id,
            'reviewer_id' => $reviewer->id,
            'date_assigned' => now()->subDays(20),
            ...$attributes,
        ]);
    }
}
