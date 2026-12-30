<?php

namespace Tests\Feature\Publications;

use App\Actions\Issues\PublishIssue;
use App\Actions\Publications\PublishArticle;
use App\Enums\IssueAssignment;
use App\Models\Issue;
use Illuminate\Support\Facades\Event;
use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationScheduled;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Submission;

final class PublishingTest extends PublicationTestCase
{
    public function test_a_first_version_becomes_the_version_of_record(): void
    {
        Event::fake([PublicationPublished::class]);
        $submission = $this->submission();
        $this->contributor($submission->currentPublication, ['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']]);

        $this->publish($submission);

        $publication = $submission->fresh()->currentPublication;
        $this->assertSame(PublicationStatus::Published, $publication->status);
        $this->assertSame([VersionStage::VersionOfRecord, 1, 0], [$publication->version_stage, $publication->version_major, $publication->version_minor]);
        $this->assertTrue($publication->date_published->isToday());
        $this->assertSame((string) $this->journal->name, $publication->journal_name->in('en'));
        $this->assertNotEmpty($publication->copyright_holder->all());
        $this->assertSame(SubmissionStatus::Published, $submission->fresh()->status);
        $this->assertSame(WorkflowStage::Done, $submission->fresh()->stage_id);
        Event::assertDispatched(PublicationPublished::class);
    }

    public function test_an_authors_original_goes_online_during_the_workflow(): void
    {
        $submission = $this->submission($this->numbered(VersionStage::AuthorOriginal), WorkflowStage::Review);

        $this->publish($submission);

        $this->assertSame(PublicationStatus::Published, $submission->fresh()->currentPublication->status);
        $this->assertSame(SubmissionStatus::Queued, $submission->fresh()->status);
        $this->assertSame(WorkflowStage::Review, $submission->fresh()->stage_id);
    }

    public function test_it_waits_for_its_issue_and_goes_online_with_it(): void
    {
        Event::fake([PublicationScheduled::class]);
        $issue = Issue::factory()->for($this->journal)->create(['published' => false]);
        $submission = $this->submission(['issue_id' => $issue->id, 'issue_assignment' => IssueAssignment::WithIssue]);

        $this->publish($submission);

        $this->assertSame(PublicationStatus::Scheduled, $submission->fresh()->currentPublication->status);
        $this->assertSame(SubmissionStatus::Scheduled, $submission->fresh()->status);
        $this->assertNull($submission->fresh()->currentPublication->date_published);
        Event::assertDispatched(PublicationScheduled::class);

        app(PublishIssue::class)->handle($issue, $this->manager);

        $this->assertSame(PublicationStatus::Published, $submission->fresh()->currentPublication->status);
        $this->assertSame(WorkflowStage::Done, $submission->fresh()->stage_id);
    }

    public function test_it_can_go_online_before_its_issue(): void
    {
        $issue = Issue::factory()->for($this->journal)->create(['published' => false]);
        $submission = $this->submission(['issue_id' => $issue->id, 'issue_assignment' => IssueAssignment::BeforeIssue]);

        $this->publish($submission);

        $this->assertSame(PublicationStatus::Published, $submission->fresh()->currentPublication->status);
        $this->assertSame(IssueAssignment::BeforeIssue, IssueAssignment::of($submission->fresh()->currentPublication));
    }

    public function test_unpublishing_returns_it_to_the_workflow_and_keeps_what_was_set(): void
    {
        Event::fake([PublicationUnpublished::class]);
        $issue = Issue::factory()->for($this->journal)->create(['published' => true]);
        $submission = $this->submission(['issue_id' => $issue->id]);
        $this->publish($submission);

        app(UnpublishPublication::class)->handle($submission->fresh()->currentPublication, $this->manager);

        $publication = $submission->fresh()->currentPublication;
        $this->assertSame(PublicationStatus::Queued, $publication->status);
        $this->assertSame($issue->id, $publication->issue_id);
        $this->assertNotNull($publication->date_published);
        $this->assertSame(SubmissionStatus::Queued, $submission->fresh()->status);
        $this->assertSame(WorkflowStage::Production, $submission->fresh()->stage_id);
        Event::assertDispatched(fn (PublicationUnpublished $event) => $event->wasCurrent && $event->previousStatus === PublicationStatus::Published);
    }

    public function test_what_is_impossible_is_refused(): void
    {
        $submission = $this->submission();
        $this->publish($submission);
        $this->assertConflict('already_published', fn () => $this->publish($submission->fresh()));

        $draft = Submission::factory()->draft()->for($this->journal)->create();
        $this->assertConflict('submission_incomplete', fn () => $this->publish($draft->fresh()));

        $declined = $this->submission();
        $declined->update(['status' => SubmissionStatus::Declined]);
        $this->assertConflict('submission_declined', fn () => $this->publish($declined->fresh()));

        $queued = $this->submission();
        $this->assertConflict('not_published', fn () => app(UnpublishPublication::class)->handle($queued->currentPublication, $this->manager));
    }

    private function publish(Submission $submission): void
    {
        app(PublishArticle::class)->handle($submission->currentPublication, $this->manager);
    }

    private function assertConflict(string $code, callable $act): void
    {
        try {
            $act();
            $this->fail("Expected the conflict $code.");
        } catch (StateConflict $conflict) {
            $this->assertSame($code, $conflict->reason);
        }
    }
}
