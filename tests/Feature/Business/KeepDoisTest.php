<?php

namespace Tests\Feature\Business;

use App\Actions\Issues\DeleteIssue;
use App\Actions\Issues\SaveIssue;
use App\Actions\Submissions\DeleteSubmission;
use App\Enums\DecisionType;
use App\Enums\DoiStatus;
use App\Enums\PublicationStatus;
use App\Enums\VersionStage;
use App\Enums\WorkflowStage;
use App\Events\DecisionRecorded;
use App\Events\IssueChanged;
use App\Events\IssuePublished;
use App\Events\PublicationChanged;
use App\Events\PublicationDeleted;
use App\Events\PublicationPublished;
use App\Events\PublicationScheduled;
use App\Events\PublicationVersionCreated;
use App\Events\ReviewAssignmentChanged;
use App\Models\Decision;
use App\Models\Doi;
use App\Models\Galley;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class KeepDoisTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->journal = Journal::factory()->create([
            'enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => ['publication', 'representation', 'issue', 'peerReview'],
        ]);
    }

    public function test_dois_are_created_when_copyediting_begins(): void
    {
        $publication = $this->publication();
        $this->decide($publication, DecisionType::SendToReview, WorkflowStage::Review);
        $this->assertNull($publication->refresh()->doi_id);

        $this->decide($publication, DecisionType::Accept, WorkflowStage::Copyediting);
        $this->assertNotNull($publication->refresh()->doi_id);
    }

    public function test_dois_are_created_on_publication_or_never(): void
    {
        $this->journal->forceFill(['doi_creation_time' => 'publicationCreationTime'])->save();
        $publication = $this->publication();
        $this->decide($publication, DecisionType::Accept, WorkflowStage::Copyediting);
        $this->assertNull($publication->refresh()->doi_id);
        $this->publish($publication);
        $this->assertNotNull($publication->refresh()->doi_id);

        PublicationScheduled::dispatch($scheduled = $this->publication(), null);
        $this->assertNotNull($scheduled->refresh()->doi_id);

        $this->journal->forceFill(['doi_creation_time' => 'neverCreationTime'])->save();
        $this->publish($publication = $this->publication());
        $issue = Issue::factory()->for($this->journal)->create();
        IssuePublished::dispatch($issue, null, false);
        $this->assertNull($publication->refresh()->doi_id);
        $this->assertNull($issue->refresh()->doi_id);
    }

    public function test_a_declined_submission_gives_its_doi_back(): void
    {
        $this->journal->forceFill(['doi_creation_time' => 'immediateCreationTime'])->save();
        $publication = $this->publication();
        PublicationVersionCreated::dispatch($publication, null);
        $this->assertNotNull($publication->refresh()->doi_id);

        $this->decide($publication, DecisionType::InitialDecline, WorkflowStage::Submission);
        $this->assertNull($publication->refresh()->doi_id);
        $this->assertDatabaseCount('dois', 0);

        $this->decide($publication, DecisionType::RevertInitialDecline, WorkflowStage::Submission);
        $this->assertNotNull($publication->refresh()->doi_id);
    }

    public function test_a_galley_that_is_added_gets_its_doi_at_once(): void
    {
        $this->journal->forceFill(['doi_creation_time' => 'immediateCreationTime'])->save();
        $publication = $this->publication();
        $galley = Galley::factory()->for($publication)->create();

        PublicationChanged::dispatch($publication, null);

        $this->assertNotNull($galley->refresh()->doi_id);
    }

    public function test_a_new_issue_gets_its_doi_at_once_if_the_journal_wants_that(): void
    {
        $this->journal->forceFill(['enabled_doi_types' => ['publication', 'issue']])->save();
        $save = fn () => app(SaveIssue::class)->handle($this->journal->issues()->make(), ['volume' => 1, 'year' => 2026, 'show_volume' => true], [], User::factory()->create())->refresh();

        $this->assertNull($save()->doi_id);
        $this->journal->forceFill(['doi_creation_time' => 'immediateCreationTime'])->save();
        $this->assertNotNull($save()->doi_id);
    }

    public function test_changes_after_publication_make_dois_stale(): void
    {
        $publication = $this->publication(DoiStatus::Registered);
        PublicationChanged::dispatch($publication, null);
        $this->assertSame(DoiStatus::Registered, $publication->doi->refresh()->status);

        $this->publish($publication);
        $this->assertSame(DoiStatus::Stale, $publication->doi->refresh()->status);

        $issue = Issue::factory()->for($this->journal)->create(['doi_id' => Doi::factory()->for($this->journal)->create(['status' => DoiStatus::Submitted])->id]);
        IssueChanged::dispatch($issue);
        $this->assertSame(DoiStatus::Stale, $issue->doi->refresh()->status);
    }

    public function test_a_new_major_version_is_news_for_the_older_ones(): void
    {
        $this->journal->forceFill(['doi_versioning' => true])->save();
        $first = $this->publication(DoiStatus::Registered);
        $first->forceFill(['status' => PublicationStatus::Published, 'version_stage' => VersionStage::VersionOfRecord, 'version_major' => 1, 'version_minor' => 0])->save();
        $second = Publication::factory()->for($first->submission)->create();
        $second->forceFill(['version_stage' => VersionStage::VersionOfRecord, 'version_major' => 2, 'version_minor' => 0])->save();

        $this->publish($second);

        $this->assertSame(DoiStatus::Stale, $first->doi->refresh()->status);
        $this->assertSame(DoiStatus::Unregistered, $second->refresh()->doi->status);
        $this->assertNotSame($first->doi_id, $second->doi_id);
    }

    public function test_a_review_that_is_hidden_again_gives_its_doi_back(): void
    {
        $this->journal->forceFill(['doi_creation_time' => 'immediateCreationTime'])->save();
        $publication = $this->publication();
        $round = ReviewRound::factory()->create(['submission_id' => $publication->submission_id, 'publication_id' => $publication->id]);
        $review = ReviewAssignment::factory()->for($round)->create([
            'date_completed' => now(), 'date_considered' => now(), 'considered' => 2, 'is_review_publicly_visible' => true,
        ]);

        ReviewAssignmentChanged::dispatch($review, null);
        $this->assertNotNull($review->refresh()->doi_id);

        // The agency knows it: to hide it and show it again is no news.
        $doi = Doi::findOrFail($review->doi_id)->forceFill(['status' => DoiStatus::Registered]);
        $doi->save();
        foreach ([false, true] as $isVisible) {
            $review->forceFill(['is_review_publicly_visible' => $isVisible])->save();
            ReviewAssignmentChanged::dispatch($review, null);
            $this->assertSame(DoiStatus::Registered, $doi->refresh()->status);
        }
        $review->forceFill(['date_completed' => now()->addDay()])->save();
        ReviewAssignmentChanged::dispatch($review, null);
        $this->assertSame(DoiStatus::Stale, $doi->refresh()->status);

        $doi->forceFill(['status' => DoiStatus::Unregistered])->save();
        $review->forceFill(['is_review_publicly_visible' => false])->save();
        ReviewAssignmentChanged::dispatch($review, null);
        $this->assertNull($review->refresh()->doi_id);
    }

    public function test_the_doi_of_a_deleted_version_goes_with_it(): void
    {
        $publication = $this->publication(DoiStatus::Unregistered);
        $publication->loadMissing('submission.journal');
        $publication->delete();

        PublicationDeleted::dispatch($publication, null);

        $this->assertDatabaseCount('dois', 0);
    }

    public function test_so_does_that_of_a_deleted_issue_or_submission(): void
    {
        $used = $this->publication(DoiStatus::Unregistered);
        $issue = Issue::factory()->for($this->journal)->create(['doi_id' => Doi::factory()->for($this->journal)->create()->id]);
        app(DeleteIssue::class)->handle($issue, null);
        app(DeleteSubmission::class)->handle($this->publication(DoiStatus::Unregistered)->submission, null);

        $this->assertSame([$used->doi_id], Doi::query()->pluck('doi_id')->all());
    }

    private function publication(?DoiStatus $status = null): Publication
    {
        $submission = Submission::factory()->for($this->journal)->create(['submission_progress' => '']);
        $publication = Publication::factory()->for($submission)->create();
        $publication->forceFill(['doi_id' => $status ? Doi::factory()->for($this->journal)->create(['status' => $status])->id : null])->save();
        $submission->forceFill(['current_publication_id' => $publication->id])->save();

        return $publication;
    }

    private function publish(Publication $publication): void
    {
        $publication->forceFill(['status' => PublicationStatus::Published, 'date_published' => today()])->save();
        PublicationPublished::dispatch($publication->fresh('submission.journal'), null);
    }

    private function decide(Publication $publication, DecisionType $type, WorkflowStage $stage): void
    {
        $publication->submission->forceFill(['stage_id' => $stage])->save();
        DecisionRecorded::dispatch(Decision::factory()->create(['submission_id' => $publication->submission_id, 'decision' => $type])->fresh('submission'));
    }
}
