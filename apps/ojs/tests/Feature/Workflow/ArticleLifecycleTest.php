<?php

namespace Tests\Feature\Workflow;

use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Doi;

/** The way of an article from the first draft to the second version. */
final class ArticleLifecycleTest extends WorkflowTestCase
{
    public function test_an_article_is_submitted_and_reaches_its_editor(): void
    {
        $this->submit();

        $this->assertCount(1, $this->sentMail('vexley@example.org'));
        $this->assertCount(1, $this->sentMail('deskman@example.org'));
        $this->assertSame(WorkflowStage::Submission, $this->submission->stage_id);

        $this->as($this->editor)->getJson($this->url('submissions?view=assigned'))->assertOk()->assertJsonPath('data.0.id', $this->submission->id);
        $this->assertEqualsCanonicalizing(['sendToReview', 'skipReview', 'initialDecline'], $this->getJson($this->to('possibleDecisions'))->json('data.*.type'));
        $this->as($this->author)->getJson($this->url('me/submissions'))->assertOk()->assertJsonPath('data.0.id', $this->submission->id);
    }

    public function test_two_rounds_of_review_and_acceptance(): void
    {
        $this->submit();
        $this->as($this->editor)->decide(DecisionType::SendToReview)->assertCreated();
        $second = $this->person('Dorothea', 'Naysayer', 'default.groups.name.externalReviewer');
        $review = $this->ask($this->reviewer);
        $declined = $this->ask($second);
        $this->assertSame('pendingReviews', $this->round()['status']);

        $this->as($second)->postJson($this->url("me/reviewAssignments/$declined->id/decline"), ['privacyConsent' => true, 'message' => ['subject' => 'Sorry', 'body' => '<p>No time</p>']])->assertOk();
        $this->review($review);
        $this->as($this->editor);
        $this->assertSame('reviewsReady', $this->round()['status']);
        $this->getJson($this->to("reviewAssignments/$review->id/review"))->assertOk()->assertSee('I know the lab.');
        $this->postJson($this->to("reviewAssignments/$review->id/confirm"))->assertOk();
        $this->assertSame('reviewsCompleted', $this->round()['status']);
        $this->decide(DecisionType::RequestResubmission)->assertCreated();

        // The author reads the reviews in the letter and answers with a new file. In the application there are open reviews only.
        $letter = $this->sentMail('vexley@example.org')->last()->getHtmlBody();
        $this->assertStringContainsString('More about liverworts, please.', $letter);
        $this->assertStringNotContainsString('I know the lab.', $letter);
        $this->as($this->author);
        $this->getJson($this->url('me/submissions?view=revisionsRequested'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($this->to('reviews'))->assertOk()->assertJsonCount(0, 'data');
        $round = $this->round();
        $this->assertNull($round['reviews']);
        $this->addFile('reviewRevision', 'Vexley revised.pdf', ['reviewRoundId' => $round['id']]);
        $this->assertSame('resubmissionSubmitted', $this->round()['status']);
        $this->getJson($this->url('me/submissions?view=revisionsSubmitted'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($this->url('me/submissionViews'))->assertOk()->assertJsonFragment(['label' => 'Revisions submitted']);

        // The second round begins with it.
        $this->as($this->editor)->getJson($this->url('submissions?view=revisionsSubmitted'))->assertOk()->assertJsonCount(1, 'data');
        $this->decide(DecisionType::NewReviewRound)->assertCreated();
        $this->assertSame([2, 'pendingReviewers'], [$this->round()['round'], $this->round()['status']]);
        $again = $this->ask($this->reviewer);
        $this->review($again, 'Much better.');
        $this->as($this->reviewer)->getJson($this->url("me/reviewAssignments/$again->id"))->assertOk()
            ->assertJsonPath('data.previousReviews.0.id', $review->id)
            ->assertJsonCount(1, 'data.files');
        $this->as($this->editor)->postJson($this->to("reviewAssignments/$again->id/confirm"))->assertOk();
        $this->decide(DecisionType::Accept)->assertCreated();

        $this->submission->refresh();
        $this->assertSame([WorkflowStage::Copyediting, SubmissionStatus::Queued], [$this->submission->stage_id, $this->submission->status]);
        $this->assertCount(1, $this->submission->currentPublication->doi()->get());
        $this->as($this->author)->getJson($this->to('decisions'))->assertOk()->assertJsonPath('data.*.type', ['accept', 'newReviewRound', 'requestResubmission', 'sendToReview']);
    }

    public function test_from_acceptance_to_an_issue_with_a_doi_and_a_second_version(): void
    {
        $this->submit();
        $this->as($this->editor)->decide(DecisionType::SkipReview)->assertCreated();
        $this->assertCount(2, $this->submission->files()->where('file_stage', FileStage::CopyeditingDraft)->get());

        // Copyediting
        $copyeditor = $this->person('Cora', 'Comma', 'default.groups.name.copyeditor');
        $this->postJson($this->to('participants'), ['userGroupId' => $this->group('default.groups.name.copyeditor')->id, 'userId' => $copyeditor->id, 'message' => ['title' => 'Please', 'text' => '<p>Copyedit this</p>']])->assertCreated();
        $this->assertCount(1, $this->sentMail('comma@example.org'));
        $this->as($copyeditor)->getJson($this->url('submissions'))->assertOk()->assertJsonPath('data.0.id', $this->submission->id);
        $this->addFile('copyedited', 'Copyedited.docx');
        $this->as($this->editor)->decide(DecisionType::SendToProduction)->assertCreated();
        $this->assertSame(WorkflowStage::Production, $this->submission->refresh()->stage_id);
        $this->assertCount(1, $this->submission->files()->where('file_stage', FileStage::ProductionReady)->get());

        // Production
        $layout = $this->person('Lars', 'Galley', 'default.groups.name.layoutEditor');
        $this->postJson($this->to('participants'), ['userGroupId' => $this->group('default.groups.name.layoutEditor')->id, 'userId' => $layout->id])->assertCreated();
        $this->as($layout);
        $galley = $this->postJson($this->toPublication('galleys'), ['label' => 'TXT', 'locale' => 'en'])->assertCreated()->json('data.id');
        $this->addFile('galley', 'article.txt', ['galleyId' => $galley]);

        // The manager plans it for an issue.
        $this->as($this->manager);
        $issue = $this->postJson($this->url('issues'), ['volume' => 1, 'number' => '1', 'year' => 2026, 'showVolume' => true, 'showNumber' => true, 'showYear' => true])->assertCreated()->json('data.id');
        $this->patchJson($this->toPublication(), ['issueId' => $issue, 'issueAssignment' => 'withIssue', 'pages' => '1-7'])->assertOk();
        $this->getJson($this->toPublication('publishing'))->assertOk()->assertJsonPath('data.outcome', 'scheduled')->assertJsonPath('data.can.publish', true);
        $this->postJson($this->toPublication('publish'))->assertOk()->assertJsonPath('data.status', 'scheduled');
        $this->assertSame([WorkflowStage::Production, SubmissionStatus::Scheduled], [$this->submission->refresh()->stage_id, $this->submission->status]);
        $this->getJson($this->url('submissions?view=scheduled'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($this->url('search?query=bryophytes'))->assertOk()->assertJsonCount(0, 'data');

        // The issue comes out.
        $this->postJson($this->url("issues/$issue/publish"))->assertOk()->assertJsonPath('data.isPublished', true);
        $first = $this->submission->refresh()->currentPublication;
        $this->assertSame([WorkflowStage::Done, SubmissionStatus::Published], [$this->submission->stage_id, $this->submission->status]);
        $doi = $first->doi()->sole();
        $this->assertStringStartsWith('10.1234/', $doi->doi);
        $this->assertSame($issue, $this->journal->refresh()->getAttribute('current_issue_id'));
        $this->getJson($this->url("issues/$issue/contents"))->assertOk()->assertSee('On moss');
        $this->getJson($this->url('dois/submissions?filter=unregistered'))->assertOk()->assertJsonPath('data.0.id', $this->submission->id);
        $this->get('/moss/oai?verb=ListRecords&metadataPrefix=oai_dc')->assertOk()->assertSee('On moss')->assertSee($doi->doi);
        $this->as($this->author)->getJson($this->url('me/submissions?view=published'))->assertOk()->assertJsonCount(1, 'data');

        // A second version
        $doi->update(['status' => DoiStatus::Registered]);
        $this->as($this->manager);
        $second = $this->postJson($this->toPublication('versions'), ['versionStage' => 'versionOfRecord', 'isMinor' => false])->assertCreated()->json('data.id');
        $this->assertSame($first->id, $this->submission->refresh()->current_publication_id);
        $this->patchJson($this->to("publications/$second"), ['title' => ['en' => 'On moss, again'], 'issueAssignment' => 'publishedIssue'])->assertOk()->assertJsonPath('data.versionMajor', 2);
        $this->postJson($this->to("publications/$second/publish"))->assertOk()->assertJsonPath('data.status', 'published');
        $this->assertSame($second, $this->submission->refresh()->current_publication_id);
        $this->assertSame($first->doi_id, $this->submission->currentPublication->doi_id);
        $this->assertSame([DoiStatus::Stale], Doi::query()->pluck('status')->all());
        $this->get('/moss/oai?verb=ListRecords&metadataPrefix=oai_dc')->assertOk()->assertSee('On moss, again');

        // It can go offline again, and harvesters hear of it.
        $this->postJson($this->to("publications/$second/unpublish"))->assertOk();
        $this->assertSame([$first->id, SubmissionStatus::Published], [$this->submission->refresh()->current_publication_id, $this->submission->status]);
        $this->postJson($this->to("publications/$first->id/unpublish"))->assertOk();
        $this->assertSame([WorkflowStage::Production, SubmissionStatus::Queued], [$this->submission->refresh()->stage_id, $this->submission->status]);
        $this->get('/moss/oai?verb=ListRecords&metadataPrefix=oai_dc')->assertOk()->assertSee('status="deleted"', false);
    }

    public function test_a_desk_reject_can_be_taken_back(): void
    {
        $this->submit();
        $this->as($this->editor)->decide(DecisionType::InitialDecline)->assertCreated();
        $this->assertSame(SubmissionStatus::Declined, $this->submission->refresh()->status);
        $this->assertCount(2, $this->sentMail('vexley@example.org'));
        $this->getJson($this->to('possibleDecisions'))->assertJsonPath('data.*.type', ['revertInitialDecline']);
        $this->postJson($this->to('decisions'), ['decision' => 'sendToReview'])->assertConflict();
        $this->as($this->author)->getJson($this->url('me/submissions?view=declined'))->assertOk()->assertJsonCount(1, 'data');

        $this->as($this->editor)->decide(DecisionType::RevertInitialDecline)->assertCreated();
        $this->assertSame([WorkflowStage::Submission, SubmissionStatus::Queued], [$this->submission->refresh()->stage_id, $this->submission->status]);
        $this->decide(DecisionType::SendToReview)->assertCreated();
        $this->ask($this->reviewer);
        $this->decide(DecisionType::Decline)->assertCreated();
        $this->assertSame([WorkflowStage::Review, SubmissionStatus::Declined], [$this->submission->refresh()->stage_id, $this->submission->status]);
        $this->decide(DecisionType::RevertDecline)->assertCreated();
        $this->assertSame('pendingReviews', $this->round()['status']);
    }

    /** @return array<string, mixed> the current one as the person who asks sees it */
    private function round(): array
    {
        return collect($this->getJson($this->to('reviewRounds'))->assertOk()->json('data'))->firstWhere('isCurrent', true);
    }
}
