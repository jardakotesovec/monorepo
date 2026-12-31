<?php

namespace Tests\Feature;

use App\Extensions\Contracts\ScreeningRule;
use Pkp\Core\Actions\Publications\PublishDuePublications;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\PublicationScheduled;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;
use RuntimeException;
use Tests\RefusesLongTitles;
use Tests\TestCase;

final class PostingTest extends TestCase
{
    public function test_s4_a_preprint_is_posted_taken_offline_and_posted_again(): void
    {
        $this->as($this->editor)->getJson($this->toPublication('publishing'))->assertOk()
            ->assertJsonPath('data.can', ['publish' => true, 'unpublish' => false])->assertJsonPath('data.versions.*.versionStage', ['authorOriginal'])
            ->assertJsonPath('data.versionNameToCome', "Author's Original 1.0");
        $this->postJson($this->toPublication('publish'))->assertOk()
            ->assertJsonPath('data.status', 'published')->assertJsonPath('data.versionStage', 'authorOriginal')->assertJsonPath('data.versionMajor', 1);
        $this->submission->refresh();
        $this->assertSame([WorkflowStage::Done, SubmissionStatus::Published], [$this->submission->stage_id, $this->submission->status]);

        $this->getJson($this->toPublication('publishing'))->assertJsonPath('data.can.unpublish', true)->assertJsonPath('data.versionNameToCome', null);
        $this->postJson($this->toPublication('unpublish'))->assertOk();
        $this->submission->refresh();
        $this->assertSame([WorkflowStage::Production, SubmissionStatus::Queued], [$this->submission->stage_id, $this->submission->status]);

        $this->postJson($this->toPublication('publish'))->assertOk()->assertJsonPath('data.versionMajor', 1);
    }

    public function test_s4_a_new_version_has_copies_of_the_galleys(): void
    {
        $this->as($this->editor)->addGalley();
        $this->addGalley();
        $this->postJson($this->toPublication('publish'))->assertOk();

        $id = $this->postJson($this->toPublication('versions'), ['versionStage' => 'authorOriginal', 'isMinor' => false])->assertCreated()->assertJsonPath('data.versionMajor', 2)->json('data.id');
        $this->postJson($this->toPublication('versions'), ['versionStage' => 'versionOfRecord'])->assertJsonValidationErrors('versionStage');
        $this->assertCount(4, SubmissionFile::query()->get());

        $this->as($this->manager)->deleteJson($this->to("publications/$id"))->assertNoContent();
        $this->assertSame(['Moss.pdf', 'Moss.pdf'], $this->publication()->galleys()->with('submissionFile')->get()->map(fn (Galley $galley) => (string) $galley->submissionFile->name)->all());
        $this->assertCount(2, SubmissionFile::query()->get());
    }

    public function test_s5_authors_post_only_where_the_server_lets_them(): void
    {
        $this->as($this->author)->postJson($this->toPublication('publish'))->assertForbidden();
        $this->patchJson($this->url('settings/posting'), ['authorsCanPost' => true])->assertForbidden();

        $this->as($this->manager)->getJson($this->url('settings/posting'))->assertOk()->assertJsonPath('data.authorsCanPost', false);
        $this->patchJson($this->url('settings/posting'), ['authorsCanPost' => true])->assertOk()->assertJsonPath('data.authorsCanPost', true);

        $this->as($this->author)->getJson($this->toPublication())->assertJsonPath('data.can.publish', true);
        $this->postJson($this->toPublication('publish'))->assertOk()->assertJsonPath('data.status', 'published');
        $this->postJson($this->toPublication('unpublish'))->assertForbidden();
        $version = $this->postJson($this->toPublication('versions'), ['isMinor' => true])->assertCreated()->json('data.id');
        $this->postJson($this->to("publications/$version/publish"))->assertOk();
        $this->assertSame($version, $this->publication()->id);

        // Not what others have written.
        $stranger = $this->person('Sten', 'Stranger', 'author');
        $this->as($stranger)->postJson($this->to("publications/$version/publish"))->assertForbidden();
    }

    public function test_s5_authors_do_not_post_what_was_declined(): void
    {
        $this->as($this->manager)->patchJson($this->url('settings/posting'), ['authorsCanPost' => true])->assertOk();
        $this->as($this->editor)->decide(DecisionType::InitialDecline)->assertCreated();

        $this->as($this->author)->getJson($this->toPublication())->assertJsonPath('data.can.publish', false);
        $this->postJson($this->toPublication('publish'))->assertForbidden();
    }

    public function test_s5_authors_do_not_post_again_what_a_moderator_took_offline(): void
    {
        $this->server->update(['authors_can_post' => true]);
        $this->as($this->author)->postJson($this->toPublication('publish'))->assertOk();
        $this->as($this->editor)->postJson($this->toPublication('unpublish'))->assertOk();

        $this->as($this->author)->getJson($this->toPublication())->assertJsonPath('data.can.publish', false);
        $this->postJson($this->toPublication('publish'))->assertForbidden();
        $this->postJson($this->toPublication('versions'), ['isMinor' => true])->assertForbidden();
        $this->getJson($this->to())->assertOk()->assertJsonPath('data.takenOffline', true);

        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();
        $version = $this->as($this->author)->postJson($this->toPublication('versions'), ['isMinor' => true])->assertCreated()->json('data.id');
        $this->postJson($this->to("publications/$version/publish"))->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_s5_a_version_that_waits_does_not_bring_back_what_a_moderator_took_offline(): void
    {
        $this->server->update(['authors_can_post' => true]);
        $first = $this->publication()->id;
        $this->as($this->author)->postJson($this->toPublication('publish'))->assertOk();
        $waiting = array_map(function (int $weeks) {
            $id = $this->postJson($this->toPublication('versions'), ['isMinor' => true])->assertCreated()->json('data.id');
            Publication::findOrFail($id)->update(['date_published' => today()->addWeeks($weeks)]);
            $this->postJson($this->to("publications/$id/publish"))->assertOk()->assertJsonPath('data.status', 'scheduled');

            return $id;
        }, [1, 2]);

        $this->as($this->editor)->postJson($this->to("publications/$first/unpublish"))->assertOk();
        $this->travel(3)->weeks();
        $this->app->make(PublishDuePublications::class)->handle();

        $this->assertSame([PublicationStatus::Queued], Publication::query()->whereKey([$first, ...$waiting])->pluck('status')->unique()->all());
        $this->assertTrue($this->submission->refresh()->taken_offline);
        $this->guest()->get("/moss/preprint/view/{$this->submission->id}")->assertNotFound();
    }

    public function test_s5_authors_know_before_they_submit_whether_they_can_post(): void
    {
        $this->app->make(Extensions::class)->add(ScreeningRule::class, RefusesLongTitles::class);
        $this->submission->update(['submission_progress' => 'review']);
        $canPost = fn (User $user) => $this->as($user)->getJson($this->toPublication())->assertOk()->json('data.can.postOnceSubmitted');

        $this->assertSame([false, true], [$canPost($this->author), $canPost($this->editor)]);
        $this->server->update(['authors_can_post' => true]);
        $this->assertTrue($canPost($this->author));
        $this->postJson($this->toPublication('publish'))->assertForbidden();
        $this->publication()->update(['title' => ['en' => 'On the many kinds of moss']]);
        $this->assertFalse($canPost($this->author));
    }

    public function test_s5_a_rule_that_cannot_be_asked_lets_no_author_post(): void
    {
        $this->app->make(Extensions::class)->add(ScreeningRule::class, RefusesLongTitles::class);
        $this->app->bind(RefusesLongTitles::class, fn () => throw new RuntimeException('Out of order'));
        $this->server->update(['authors_can_post' => true]);
        // Tests see an error of an optional part, which readers do not.
        $this->app['env'] = 'local';

        $this->as($this->author)->postJson($this->toPublication('publish'))->assertServerError();
        $this->assertSame(PublicationStatus::Queued, $this->publication()->status);
        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();
    }

    public function test_s5_a_rule_can_leave_a_preprint_to_the_moderators(): void
    {
        $this->app->make(Extensions::class)->add(ScreeningRule::class, RefusesLongTitles::class);
        $this->server->update(['authors_can_post' => true]);
        $this->as($this->manager)->getJson($this->url('settings/posting'))->assertOk()->assertJsonPath('data.screeningRules.*.title', ['Short titles']);

        $this->publication()->update(['title' => ['en' => 'On the many kinds of moss']]);
        $publishing = $this->as($this->author)->getJson($this->toPublication('publishing'))->assertOk()->assertJsonPath('data.can.publish', false);
        $this->assertSame([['property' => 'screening', 'locale' => null, 'message' => 'A moderator has to look at the title.']], $publishing->json('data.problems'));
        $this->postJson($this->toPublication('publish'))->assertJsonValidationErrors(['screening' => 'A moderator has to look at the title.']);

        // It is about what authors do by themselves.
        $this->as($this->editor)->getJson($this->toPublication('publishing'))->assertJsonPath('data.can.publish', true);
        $this->publication()->update(['title' => ['en' => 'On moss']]);
        $this->as($this->author)->postJson($this->toPublication('publish'))->assertOk()->assertJsonPath('data.status', 'published');
    }

    public function test_s4_a_preprint_waits_for_its_date(): void
    {
        $date = today()->addWeek();
        $this->as($this->editor)->patchJson($this->toPublication(), ['publicationDate' => $date->toDateString()])->assertOk();
        $this->getJson($this->toPublication('publishing'))->assertOk()->assertJsonPath('data.outcome', 'scheduled')
            ->assertJsonPath('data.message', fn (string $message) => str_contains($message, 'posted on '.$date->format('F j, Y')));
        $this->postJson($this->toPublication('publish'))->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->getJson($this->url('submissions?view=scheduled'))->assertOk()->assertJsonPath('data.0.id', $this->submission->id)->assertSee('To be posted on');
        $this->guest()->get("/moss/preprint/view/{$this->submission->id}")->assertNotFound();
        $this->assertCount(0, $this->sentMail());

        // Without a date it would wait for ever.
        $this->as($this->editor)->patchJson($this->toPublication(), ['publicationDate' => null])->assertJsonValidationErrors('publicationDate');

        $this->app->make(PublishDuePublications::class)->handle();
        $this->assertSame(SubmissionStatus::Scheduled, $this->submission->refresh()->status);

        $this->travelTo($date->addHour());
        $this->app->make(PublishDuePublications::class)->handle();
        $this->assertSame(SubmissionStatus::Published, $this->submission->refresh()->status);
        $this->guest()->get("/moss/preprint/view/{$this->submission->id}")->assertOk();
        $this->assertCount(1, $this->sentMail('vexley@example.org'));
    }

    public function test_s4_everybody_sees_in_the_lists_which_day_they_wait_for(): void
    {
        $dates = [today()->addWeek(), today()->addWeeks(2)];

        foreach ($dates as $date) {
            $this->submission = Submission::factory()->create(['context_id' => $this->server->id]);
            $this->addParticipant($this->editor, 'sectionEditor');
            $this->addParticipant($this->author, 'author');
            $this->publication()->update(['date_published' => $date]);
            $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();
        }

        foreach ([$this->editor->id => 'submissions?view=scheduled', $this->author->id => 'me/submissions?view=scheduled'] as $user => $list) {
            $notices = $this->as(User::findOrFail($user))->getJson($this->url($list))->assertOk()->json('data.*.notices.*.text');
            $this->assertEqualsCanonicalizing(array_map(fn ($date) => 'To be posted on '.$date->format('F j, Y'), $dates), $notices);
        }
    }

    public function test_s4_it_can_be_taken_back_before_its_date(): void
    {
        $this->publication()->update(['date_published' => today()->addWeek()]);
        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->postJson($this->toPublication('publish'))->assertConflict();
        $this->postJson($this->toPublication('unpublish'))->assertOk()->assertJsonPath('data.status', 'queued');

        $this->travel(2)->weeks();
        $this->app->make(PublishDuePublications::class)->handle();
        $this->assertSame(SubmissionStatus::Queued, $this->submission->refresh()->status);
    }

    public function test_s4_a_date_of_today_or_before_is_no_reason_to_wait(): void
    {
        foreach ([today(), today()->subYear()] as $date) {
            $this->publication()->update(['date_published' => $date]);
            $this->as($this->editor)->getJson($this->toPublication('publishing'))->assertJsonPath('data.outcome', 'published');
            $this->postJson($this->toPublication('publish'))->assertOk()
                ->assertJsonPath('data.status', 'published')->assertJsonPath('data.publicationDate', $date->toDateString());
            $this->postJson($this->toPublication('unpublish'))->assertOk();
        }
    }

    public function test_s4_a_listener_can_refuse_to_schedule_it(): void
    {
        $this->publication()->update(['date_published' => today()->addWeek()]);
        $this->app['events']->listen(PublicationScheduled::class, fn () => throw new StateConflict('not_now', 'Not now.'));

        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertConflict();
        $this->assertSame(SubmissionStatus::Queued, $this->submission->refresh()->status);
    }

    public function test_s9_authors_work_with_the_galleys_until_the_preprint_is_posted(): void
    {
        $galley = $this->as($this->author)->addGalley();
        $file = $this->publication()->galleys()->sole()->submission_file_id;
        $this->patchJson($this->toPublication("galleys/$galley"), ['label' => 'Full text'])->assertOk()->assertJsonPath('data.label', 'Full text');
        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();

        $this->as($this->author)->patchJson($this->toPublication("galleys/$galley"), ['label' => 'PDF'])->assertForbidden();
        $this->deleteJson($this->to("files/$file"))->assertForbidden();
        $this->getJson($this->to("files/$file"))->assertOk();
        $this->as($this->editor)->patchJson($this->toPublication("galleys/$galley"), ['label' => 'PDF'])->assertOk();
    }

    public function test_s9_authors_who_cannot_edit_the_preprint_only_see_its_galleys(): void
    {
        $galley = $this->as($this->author)->addGalley();
        $file = $this->publication()->galleys()->sole()->submission_file_id;
        $upload = $this->upload('Other.pdf');
        StageAssignment::query()->where('submission_id', $this->submission->id)->where('user_id', $this->author->id)->update(['can_change_metadata' => false]);

        $this->as($this->author)->getJson($this->toPublication())->assertOk()->assertJsonPath('data.can.manageGalleys', false);
        $this->getJson($this->toPublication('galleys'))->assertOk()->assertJsonPath('data.0.file.can.update', false);
        $this->getJson($this->to("files/$file"))->assertOk();
        $this->postJson($this->toPublication('galleys'), ['label' => 'Web page', 'locale' => 'en'])->assertForbidden();
        $this->patchJson($this->toPublication("galleys/$galley"), ['label' => 'Full text'])->assertForbidden();
        $this->putJson($this->toPublication('galleys/order'), ['galleyIds' => [$galley]])->assertForbidden();
        $this->deleteJson($this->toPublication("galleys/$galley"))->assertForbidden();
        $this->patchJson($this->to("files/$file"), ['name' => ['en' => 'Other.pdf']])->assertForbidden();
        $this->postJson($this->to("files/$file/revisions"), ['uploadId' => $upload, 'genreId' => Genre::query()->value('genre_id')])->assertForbidden();
        $this->deleteJson($this->to("files/$file"))->assertForbidden();
        $this->assertSame(1, $this->publication()->galleys()->count());

        // A moderator who cannot edit the metadata still prepares the files.
        StageAssignment::query()->where('submission_id', $this->submission->id)->where('user_id', $this->editor->id)->update(['can_change_metadata' => false]);
        $this->as($this->editor)->patchJson($this->toPublication("galleys/$galley"), ['label' => 'Full text'])->assertOk();
    }

    public function test_s7_authors_say_later_that_it_has_appeared(): void
    {
        $this->as($this->editor)->postJson($this->toPublication('publish'))->assertOk();
        $this->as($this->author)->putJson($this->toPublication('relation'), ['relationStatus' => 'published', 'vorDoi' => 'https://doi.org/10.1234/moss'])->assertOk();

        $this->assertSame('https://doi.org/10.1234/moss', Publication::sole()->vor_doi);
        $this->as($this->editor)->getJson($this->toPublication('publishing'))->assertOk()
            ->assertJsonPath('data.message', fn (string $message) => str_contains($message, "been <a href='https://doi.org/10.1234/moss' target='_blank'>published</a>."));
        Publication::sole()->update(['vor_doi' => null]);
        $this->getJson($this->toPublication('publishing'))->assertJsonPath('data.message', fn (string $message) => str_ends_with($message, 'but no DOI is available yet.'));

        // The form still has the address, but does not show it.
        $this->as($this->author)->putJson($this->toPublication('relation'), ['relationStatus' => 'notPublished', 'vorDoi' => 'https://doi.org/10.1234/moss'])->assertOk();
        $this->assertNull(Publication::sole()->vor_doi);
        // In 3.6 the address stayed.
        Publication::sole()->update(['vor_doi' => 'https://doi.org/10.1234/moss']);
        $this->as($this->editor)->getJson($this->toPublication('publishing'))->assertOk()
            ->assertJsonPath('data.message', fn (string $message) => ! str_contains($message, '10.1234'));
    }

    public function test_a_scheduled_preprint_is_changed_by_its_moderators_only(): void
    {
        $this->as($this->author)->patchJson($this->toPublication(), ['title' => ['en' => 'On green moss']])->assertOk();
        $this->as($this->editor)->patchJson($this->toPublication(), ['publicationDate' => now()->addMonth()->toDateString()])->assertOk();
        $this->postJson($this->toPublication('publish'))->assertOk()->assertJsonPath('data.status', 'scheduled');

        $this->as($this->author)->patchJson($this->toPublication(), ['title' => ['en' => 'On moss']])->assertForbidden();
        $this->as($this->editor)->patchJson($this->toPublication(), ['title' => ['en' => 'On moss']])->assertOk();
    }
}
