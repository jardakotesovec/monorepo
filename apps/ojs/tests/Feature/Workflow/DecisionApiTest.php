<?php

namespace Tests\Feature\Workflow;

use App\Enums\PaymentType;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\LibraryFileType;
use Pkp\Core\Enums\NotificationDelivery;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\DecisionRecorded;
use Pkp\Core\Events\SubmissionStageChanged;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Notifications\NotificationPreferences;
use Tests\ReadsSentMail;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class DecisionApiTest extends TestCase
{
    use ReadsSentMail, RefreshDatabase;

    private Submission $submission;

    private User $editor;

    private User $author;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->createSite();
        $this->submission = Submission::factory()->create();
        $this->submission->currentPublication()->first()->update(['title' => ['en' => 'On moss']]);
        $this->editor = User::factory()->create(['email' => 'editor@example.org'])->fresh();
        $this->assign($this->editor, $this->submission, Role::SectionEditor);
        $this->author = User::factory()->create(['email' => 'author@example.org', 'given_name' => ['en' => 'Ana'], 'family_name' => ['en' => 'Silva']])->fresh();
        $this->assign($this->author, $this->submission, Role::Author);
        $this->url = "/api/v2/journals/{$this->submission->context->path}/submissions/{$this->submission->id}";
        Sanctum::actingAs($this->editor);
    }

    /** @return array<string, array{WorkflowStage, SubmissionStatus, list<string>}> */
    public static function stages(): array
    {
        return [
            'submission' => [WorkflowStage::Submission, SubmissionStatus::Queued, ['sendToReview', 'skipReview', 'initialDecline']],
            'submission, declined' => [WorkflowStage::Submission, SubmissionStatus::Declined, ['revertInitialDecline']],
            'review' => [WorkflowStage::Review, SubmissionStatus::Queued, ['requestRevisions', 'requestResubmission', 'accept', 'newReviewRound', 'cancelReviewRound', 'decline']],
            'review, declined' => [WorkflowStage::Review, SubmissionStatus::Declined, ['revertDecline']],
            'copyediting' => [WorkflowStage::Copyediting, SubmissionStatus::Queued, ['sendToProduction', 'backFromCopyediting']],
            'production' => [WorkflowStage::Production, SubmissionStatus::Queued, ['backFromProduction']],
        ];
    }

    /** @param list<string> $types */
    #[DataProvider('stages')]
    public function test_each_stage_has_its_decisions(WorkflowStage $stage, SubmissionStatus $status, array $types): void
    {
        $this->inStage($stage, $status);

        $response = $this->getJson("$this->url/possibleDecisions")->assertOk();

        $this->assertEqualsCanonicalizing($types, $response->json('data.*.type'));
        $this->assertSame([], array_filter($response->json('data.*.obstacle')));

        foreach ($types as $type) {
            $this->getJson("$this->url/possibleDecisions/$type")->assertOk()->assertJsonPath('data.type', $type);
        }
    }

    /** @return array<string, array{DecisionType, WorkflowStage, WorkflowStage, SubmissionStatus, ?ReviewRoundStatus}> */
    public static function effects(): array
    {
        [$queued, $declined] = [SubmissionStatus::Queued, SubmissionStatus::Declined];

        return [
            'send to review' => [DecisionType::SendToReview, WorkflowStage::Submission, WorkflowStage::Review, $queued, ReviewRoundStatus::PendingReviewers],
            'skip review' => [DecisionType::SkipReview, WorkflowStage::Submission, WorkflowStage::Copyediting, $queued, null],
            'initial decline' => [DecisionType::InitialDecline, WorkflowStage::Submission, WorkflowStage::Submission, $declined, null],
            'accept' => [DecisionType::Accept, WorkflowStage::Review, WorkflowStage::Copyediting, $queued, ReviewRoundStatus::Accepted],
            'decline' => [DecisionType::Decline, WorkflowStage::Review, WorkflowStage::Review, $declined, ReviewRoundStatus::Declined],
            'request revisions' => [DecisionType::RequestRevisions, WorkflowStage::Review, WorkflowStage::Review, $queued, ReviewRoundStatus::RevisionsRequested],
            'request resubmission' => [DecisionType::RequestResubmission, WorkflowStage::Review, WorkflowStage::Review, $queued, ReviewRoundStatus::ResubmissionRequested],
            'new round' => [DecisionType::NewReviewRound, WorkflowStage::Review, WorkflowStage::Review, $queued, ReviewRoundStatus::PendingReviewers],
            'send to production' => [DecisionType::SendToProduction, WorkflowStage::Copyediting, WorkflowStage::Production, $queued, null],
            'back from copyediting' => [DecisionType::BackFromCopyediting, WorkflowStage::Copyediting, WorkflowStage::Submission, $queued, null],
            'back from production' => [DecisionType::BackFromProduction, WorkflowStage::Production, WorkflowStage::Copyediting, $queued, null],
        ];
    }

    #[DataProvider('effects')]
    public function test_a_decision_moves_the_submission(DecisionType $type, WorkflowStage $from, WorkflowStage $to, SubmissionStatus $status, ?ReviewRoundStatus $round): void
    {
        Event::fake([DecisionRecorded::class, SubmissionStageChanged::class]);
        $this->inStage($from);

        $this->decide($type)->assertCreated()
            ->assertJsonPath('data.type', lcfirst($type->name))
            ->assertJsonPath('data.editor.id', $this->editor->id);

        $this->submission->refresh();
        $this->assertSame($to, $this->submission->stage_id);
        $this->assertSame($status, $this->submission->status);
        $this->assertSame($round, $this->submission->currentReviewRound()->first()?->status);
        $this->assertSame($from, Decision::sole()->stage_id);
        $this->assertSame(SubmissionLogEvent::DecisionMade, $this->submission->eventLog()->orderBy('log_id')->first()->event_type);
        Event::assertDispatched(DecisionRecorded::class);
        Event::assertDispatchedTimes(SubmissionStageChanged::class, $from === $to ? 0 : 1);
        $this->assertCount(0, $this->sentMail());
    }

    public function test_a_declined_submission_can_go_on(): void
    {
        $this->inStage(WorkflowStage::Review);
        $this->decide(DecisionType::RequestRevisions)->assertCreated();
        $this->travel(5)->seconds();
        $this->decide(DecisionType::Decline)->assertCreated();
        $this->decide(DecisionType::Accept)->assertConflict()->assertJsonPath('code', 'wrong_status');
        $this->travel(5)->seconds();
        $this->decide(DecisionType::RevertDecline)->assertCreated();

        $this->submission->refresh();
        $this->assertSame(SubmissionStatus::Queued, $this->submission->status);
        $this->assertSame(ReviewRoundStatus::RevisionsRequested, $this->submission->currentReviewRound()->first()->status);
        $this->assertSame([NotificationType::DecisionRequestRevisions], $this->requestsToTheAuthor());
    }

    public function test_after_a_cancelled_round_the_authors_find_again_what_was_asked_before(): void
    {
        $this->inStage(WorkflowStage::Review);
        $this->decide(DecisionType::RequestResubmission)->assertCreated();
        $this->decide(DecisionType::NewReviewRound)->assertCreated();
        $this->assertSame([], $this->requestsToTheAuthor());

        $this->decide(DecisionType::CancelReviewRound)->assertCreated();
        $this->assertSame([NotificationType::DecisionRequestResubmission], $this->requestsToTheAuthor());
    }

    /** @return list<NotificationType> */
    private function requestsToTheAuthor(): array
    {
        return UserNotification::where('user_id', $this->author->id)
            ->whereIn('type', [NotificationType::DecisionRequestRevisions, NotificationType::DecisionRequestResubmission])->pluck('type')->all();
    }

    public function test_a_submission_returns_from_copyediting_to_its_last_round(): void
    {
        $this->inStage(WorkflowStage::Review);
        $this->decide(DecisionType::Accept)->assertCreated();
        $this->decide(DecisionType::BackFromCopyediting)->assertCreated();

        $this->assertSame(WorkflowStage::Review, $this->submission->refresh()->stage_id);
        $this->assertSame(1, $this->submission->reviewRounds()->count());
        // Nobody has reviewed yet.
        $this->assertSame(ReviewRoundStatus::PendingReviewers, $this->submission->currentReviewRound()->first()->status);
    }

    public function test_what_was_never_reviewed_returns_from_copyediting_to_the_beginning(): void
    {
        $this->inStage(WorkflowStage::Copyediting);
        $letter = fn () => $this->getJson("$this->url/possibleDecisions/backFromCopyediting")->assertOk();

        $letter()->assertJsonPath('data.label', 'Move to Submission')
            ->assertJsonPath('data.letters.authors.templates.0.key', 'EDITOR_DECISION_BACK_TO_SUBMISSION');
        ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'publication_id' => $this->submission->current_publication_id]);
        $letter()->assertJsonPath('data.label', 'Move to Review')
            ->assertJsonPath('data.letters.authors.templates.0.key', 'EDITOR_DECISION_BACK_FROM_COPYEDITING');
    }

    public function test_authors_and_reviewers_are_told(): void
    {
        $round = $this->inStage(WorkflowStage::Review);
        $review = ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'submission_id' => $this->submission->id, 'date_confirmed' => now(), 'date_completed' => now(), 'considered' => ReviewConsideration::Viewed,
            'reviewer_id' => User::factory()->create(['email' => 'reviewer@example.org', 'given_name' => ['en' => 'Rita'], 'family_name' => ['en' => 'Referee']])->id]);
        $attachment = $this->file(['file_stage' => FileStage::ReviewAttachment, 'name' => ['en' => 'Review by Rita.pdf'], 'assoc_type' => $review->getMorphClass(), 'assoc_id' => $review->id]);
        $upload = $this->upload('Guide.pdf');

        $this->decide(DecisionType::RequestRevisions, ['reviewRoundId' => $round->id, 'letters' => [
            'authors' => ['subject' => 'About {$submissionTitle}', 'body' => '<p>Dear {$recipientName}, see below. {$unknown}</p>', 'bcc' => ['me@example.org'], 'submissionFileIds' => [$attachment->id], 'uploadIds' => [$upload->id]],
            'reviewers' => ['subject' => 'Thanks', 'body' => '<p>Dear {$recipientName}, {$authors} will revise.</p>'],
        ]])->assertCreated();

        $toAuthor = $this->sentMail('author@example.org')->sole();
        $this->assertSame('About On moss', $toAuthor->getSubject());
        $this->assertStringContainsString('Dear Ana Silva, see below.', $toAuthor->getHtmlBody());
        $this->assertSame('me@example.org', $toAuthor->getBcc()[0]->getAddress());
        $this->assertSame('editor@example.org', $toAuthor->getFrom()[0]->getAddress());
        $this->assertCount(2, $names = $this->attachmentsOf($toAuthor));
        $this->assertContains('Guide.pdf', $names);
        $this->assertStringNotContainsString('Rita', implode($names).$toAuthor->toString());
        $this->assertTrue((bool) $attachment->refresh()->viewable);

        $toReviewer = $this->sentMail('reviewer@example.org')->sole();
        $this->assertStringContainsString('Dear Rita Referee, ', $toReviewer->getHtmlBody());
        $this->assertStringNotContainsString('Silva', $toReviewer->toString());
        $review->refresh();
        $this->assertSame(ReviewConsideration::Considered, $review->considered);
        $this->assertNotNull($review->date_acknowledged);

        $sent = $this->submission->eventLog()->where('event_type', SubmissionLogEvent::DecisionEmailSent)->sole();
        $this->assertSame([1, 'Thanks'], [$sent->recipient_count, $sent->subject]);
        $this->assertSame([NotificationType::DecisionRequestRevisions], UserNotification::where('user_id', $this->author->id)->get()->pluck('type')->all());

        $this->decide(DecisionType::Accept)->assertCreated();
        $this->assertSame(0, UserNotification::where('user_id', $this->author->id)->count());
    }

    public function test_the_other_authors_get_a_copy_if_the_journal_wants_it(): void
    {
        $this->submission->context->update(['notify_all_authors' => true]);
        $second = User::factory()->create(['email' => 'second@example.org', 'given_name' => ['en' => 'Ben']])->fresh();
        $this->assign($second, $this->submission, Role::Author);
        Contributor::factory()->create(['publication_id' => $this->submission->current_publication_id, 'email' => 'coauthor@example.org']);
        Contributor::factory()->create(['publication_id' => $this->submission->current_publication_id, 'email' => 'Author@example.org']);

        $this->decide(DecisionType::InitialDecline, ['letters' => ['authors' => ['subject' => 'About {$submissionTitle}', 'body' => '<p>Sorry, {$recipientName}</p>']]])->assertCreated();

        $this->assertCount(1, $this->sentMail('author@example.org'));
        $copy = $this->sentMail('coauthor@example.org')->sole();
        $this->assertSame('About On moss', $copy->getSubject());
        $this->assertStringContainsString('Sorry, Ana Silva', $copy->getHtmlBody());
        $this->assertStringContainsString('intended for the submitting author, Ana Silva, and', $copy->getHtmlBody());
        $this->assertCount(2, $this->sentMail());
    }

    public function test_an_author_with_a_disabled_account_gets_only_the_copy(): void
    {
        $this->submission->context->update(['notify_all_authors' => true]);
        $second = User::factory()->create(['email' => 'second@example.org', 'given_name' => ['en' => 'Ben'], 'disabled' => 1])->fresh();
        $this->assign($second, $this->submission, Role::Author);
        $without = Contributor::factory()->create(['publication_id' => $this->submission->current_publication_id, 'email' => 'third@example.org']);
        $letters = ['authors' => ['subject' => 'Declined', 'body' => '<p>Sorry, {$recipientName}</p>', 'cc' => ['third@example.org']]];
        $this->getJson("$this->url/possibleDecisions/initialDecline")->assertOk()->assertJsonPath('data.letters.authors.recipients', [['id' => $this->author->id, 'name' => 'Ana Silva']]);

        // Who is no contributor gets nothing at all.
        $this->decide(DecisionType::InitialDecline, ['letters' => $letters])->assertCreated();
        $this->assertStringContainsString('Sorry, Ana Silva<', $this->sentMail()->sole()->getHtmlBody());

        $this->decide(DecisionType::RevertInitialDecline)->assertCreated();
        $without->update(['email' => 'Second@example.org']);
        $this->decide(DecisionType::InitialDecline, ['letters' => $letters])->assertCreated();
        $this->assertCount(2, $this->sentMail('author@example.org'));
        $this->assertCount(3, $this->sentMail());
        $this->assertStringContainsString('was sent to Ana Silva from', $this->sentMail('Second@example.org')->sole()->getHtmlBody());

        // Without anybody to write to there is no letter, and so no copy.
        $this->decide(DecisionType::RevertInitialDecline)->assertCreated();
        $this->author->update(['disabled' => 1]);
        $this->getJson("$this->url/possibleDecisions/initialDecline")->assertOk()->assertJsonPath('data.letters.authors', null);
        $this->decide(DecisionType::InitialDecline, ['letters' => $letters])->assertUnprocessable()->assertJsonValidationErrors('letters.authors');
        $this->decide(DecisionType::InitialDecline)->assertCreated();
        $this->assertCount(3, $this->sentMail());
    }

    public function test_an_account_that_was_disabled_while_the_letter_was_written_does_not_stop_the_decision(): void
    {
        $second = User::factory()->create(['email' => 'second@example.org'])->fresh();
        $this->assign($second, $this->submission, Role::Author);
        $letter = fn (int ...$ids) => ['letters' => ['authors' => ['subject' => 'Declined', 'body' => '<p>Sorry</p>', 'recipientIds' => $ids]]];
        $second->update(['disabled' => 1]);

        // Of others nobody learns whether they are disabled.
        $stranger = User::factory()->create(['disabled' => 1]);
        $this->decide(DecisionType::InitialDecline, $letter($this->author->id, $stranger->id))->assertJsonValidationErrors('letters.authors.recipientIds.1');

        $this->decide(DecisionType::InitialDecline, $letter($second->id, $this->author->id))->assertCreated();
        $this->assertCount(1, $this->sentMail());
        $this->assertCount(1, $this->sentMail('author@example.org'));

        // Without anybody left there is no letter.
        $this->decide(DecisionType::RevertInitialDecline)->assertCreated();
        $this->author->update(['disabled' => 1]);
        $this->decide(DecisionType::InitialDecline, $letter($second->id, $this->author->id))->assertCreated();
        $this->assertCount(1, $this->sentMail());
    }

    public function test_files_go_along_to_the_new_round(): void
    {
        $file = $this->file(['file_stage' => FileStage::Submission]);
        $steps = $this->getJson("$this->url/possibleDecisions/sendToReview")->assertOk()
            ->assertJsonPath('data.files.fileStage', 'reviewFile')
            ->assertJsonPath('data.files.lists.0.fileStage', 'submission')
            ->assertJsonPath('data.files.lists.0.isSelected', true);
        $this->assertSame([$file->id], $steps->json('data.files.lists.0.files.*.id'));
        $this->assertContains('submissionTitle', $steps->json('data.letters.authors.placeholders.*.name'));

        $this->decide(DecisionType::SendToReview, ['fileIds' => [$file->id]])->assertCreated();

        $copy = $this->submission->files()->where('file_stage', FileStage::ReviewFile)->sole();
        $this->assertSame($file->id, $copy->source_submission_file_id);
        $this->assertSame([$copy->id], $this->submission->currentReviewRound()->first()->files()->pluck('submission_files.submission_file_id')->all());
        $this->assertSame(FileStage::Submission, $file->refresh()->file_stage);
    }

    public function test_nothing_happens_if_something_fails(): void
    {
        $foreign = SubmissionFile::factory()->create();
        $reviewer = User::factory()->create();

        $this->decide(DecisionType::SendToReview, ['fileIds' => [$foreign->id]])->assertUnprocessable()->assertJsonValidationErrors('fileIds.0');
        $this->decide(DecisionType::SendToReview, ['letters' => ['authors' => ['subject' => '', 'body' => '<p></p>', 'recipientIds' => [$reviewer->id], 'submissionFileIds' => [$foreign->id], 'uploadIds' => [TemporaryFile::factory()->create()->id]]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['letters.authors.subject', 'letters.authors.body', 'letters.authors.recipientIds.0', 'letters.authors.submissionFileIds.0', 'letters.authors.uploadIds.0']);
        // All that is wrong with a letter at once, so that nobody has to try again and again.
        $this->decide(DecisionType::SendToReview, ['letters' => ['authors' => ['subject' => ' ', 'body' => '', 'recipientIds' => [], 'cc' => ['nobody']]]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['letters.authors.subject' => __('validator.required'), 'letters.authors.body' => __('validator.required'), 'letters.authors.recipientIds' => __('validator.required'), 'letters.authors.cc.0' => __('validator.email')]);
        $this->decide(DecisionType::SendToReview, ['letters' => ['reviewers' => ['subject' => 'a', 'body' => 'b']], 'requestFee' => true])
            ->assertUnprocessable()->assertJsonValidationErrors(['letters.reviewers', 'requestFee']);
        $this->postJson("$this->url/decisions", ['decision' => 'maybe'])->assertUnprocessable()->assertJsonValidationErrors('decision');

        $this->assertSame(0, Decision::count());
        $this->assertCount(0, $this->sentMail());
    }

    public function test_a_decision_in_another_stage_or_round_is_a_conflict(): void
    {
        $this->decide(DecisionType::Accept)->assertConflict()->assertJsonPath('code', 'wrong_stage');
        $this->getJson("$this->url/possibleDecisions/accept")->assertConflict();
        $this->getJson("$this->url/possibleDecisions/nothing")->assertNotFound();

        $round = $this->inStage(WorkflowStage::Review);
        $this->decide(DecisionType::NewReviewRound, ['reviewRoundId' => $round->id])->assertCreated();
        $this->decide(DecisionType::NewReviewRound, ['reviewRoundId' => $round->id])->assertConflict()->assertJsonPath('code', 'round_is_over');
        $this->getJson("$this->url/possibleDecisions/accept?reviewRoundId=$round->id")->assertConflict()->assertJsonPath('code', 'round_is_over');
        $this->assertSame([1, 2], $this->submission->reviewRounds()->orderBy('round')->pluck('round')->all());

        $this->submission->update(['submission_progress' => 'details', 'stage_id' => WorkflowStage::Submission]);
        $this->decide(DecisionType::SendToReview)->assertConflict()->assertJsonPath('code', 'submission_incomplete');
    }

    public function test_a_round_can_be_cancelled_until_somebody_has_answered(): void
    {
        $first = $this->inStage(WorkflowStage::Review);
        $second = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'publication_id' => $this->submission->current_publication_id, 'round' => 2]);
        $review = ReviewAssignment::factory()->create(['review_round_id' => $second->id, 'submission_id' => $this->submission->id, 'date_confirmed' => now(),
            'reviewer_id' => User::factory()->create(['email' => 'reviewer@example.org'])->id]);

        $this->decide(DecisionType::CancelReviewRound)->assertConflict()->assertJsonPath('code', 'review_in_progress');
        $this->assertNotNull(collect($this->getJson("$this->url/possibleDecisions")->json('data'))->firstWhere('type', 'cancelReviewRound')['obstacle']);

        $review->update(['date_confirmed' => null]);
        $this->decide(DecisionType::CancelReviewRound, ['letters' => ['reviewers' => ['subject' => 'Off', 'body' => '<p>Not needed</p>']]])->assertCreated();

        $this->assertSame([$first->id], $this->submission->reviewRounds()->pluck('review_round_id')->all());
        $this->assertSame(0, ReviewAssignment::count());
        $this->assertSame(1, Decision::where('decision', DecisionType::CancelReviewRound)->count());
        $this->assertSame(WorkflowStage::Review, $this->submission->refresh()->stage_id);
        $this->assertCount(1, $this->sentMail('reviewer@example.org'));

        $this->decide(DecisionType::CancelReviewRound)->assertCreated();
        $this->assertSame(WorkflowStage::Submission, $this->submission->refresh()->stage_id);
    }

    public function test_a_recommendation_begins_a_discussion_with_those_who_decide(): void
    {
        $this->inStage(WorkflowStage::Review);
        $adviser = User::factory()->create()->fresh();
        $this->assign($adviser, $this->submission, Role::SectionEditor, ['recommend_only' => true]);
        Sanctum::actingAs($adviser);

        $this->assertSame(['recommendRevisions', 'recommendResubmission', 'recommendAccept', 'recommendDecline'], $this->getJson("$this->url/possibleDecisions")->json('data.*.type'));
        $this->getJson("$this->url/possibleDecisions/recommendAccept")->assertOk()
            ->assertJsonPath('data.letters.editors.recipients.0.id', $this->editor->id)
            ->assertJsonPath('data.letters.editors.isRequired', true)
            ->assertJsonPath('data.letters.authors', null);
        $this->decide(DecisionType::Accept)->assertForbidden();
        $this->decide(DecisionType::RecommendAccept)->assertUnprocessable()->assertJsonValidationErrors('letters.editors');

        $letter = ['subject' => 'My view', 'body' => '<p>{$editors}: {$recommendation}</p>', 'uploadIds' => [$this->upload('Notes.pdf', $adviser)->id]];
        $this->decide(DecisionType::RecommendAccept, ['letters' => ['editors' => $letter]])->assertCreated();
        // On the button "Recommend Accept", as a recommendation:
        $this->getJson("$this->url/possibleDecisions")->assertJsonPath('data.2.label', 'Recommend Accept');
        $this->getJson("$this->url/decisions")->assertJsonPath('data.0.label', 'Accept Submission');

        $task = EditorialTask::sole();
        $this->assertSame('My view', $task->title);
        $this->assertEqualsCanonicalizing([$adviser->id, $this->editor->id], $task->participants()->pluck('user_id')->all());
        $this->assertStringContainsString(e($this->editor->name()), $task->headnote()->sole()->contents);
        $email = $this->sentMail()->sole();
        $this->assertSame('editor@example.org', $email->getTo()[0]->getAddress());
        $this->assertSame(['Notes.pdf'], $this->attachmentsOf($email));
        $this->assertStringContainsString('unsubscribe', $email->getHtmlBody());
        $this->assertSame([$this->editor->id], UserNotification::where('type', NotificationType::NewTask)->pluck('user_id')->all());
        $this->assertSame(ReviewRoundStatus::RecommendationsCompleted, $this->submission->currentReviewRound()->first()->status);
        $this->assertSame(SubmissionLogEvent::RecommendationMade, $this->submission->eventLog()->orderBy('log_id')->first()->event_type);

        [$otherAdviser, $assistant] = User::factory()->count(2)->create()->all();
        $this->assign($otherAdviser->fresh(), $this->submission, Role::SectionEditor, ['recommend_only' => true]);
        $this->assign($assistant->fresh(), $this->submission, Role::Assistant);

        foreach ([[$this->editor, 1], [$adviser, 1], [$otherAdviser, 0], [$assistant, 0], [$this->author, 0]] as [$reader, $count]) {
            Sanctum::actingAs($reader);
            $this->getJson("$this->url/decisions")->assertOk()->assertJsonCount($count, 'data');
        }
    }

    public function test_a_file_of_a_library_goes_with_a_recommendation(): void
    {
        $this->inStage(WorkflowStage::Review);
        $adviser = User::factory()->create()->fresh();
        $this->assign($adviser, $this->submission, Role::SectionEditor, ['recommend_only' => true]);
        $file = LibraryFile::factory()->create(['context_id' => $this->submission->context_id, 'original_file_name' => 'Guide.pdf', 'type' => LibraryFileType::Report]);
        Storage::disk('local')->put($file->path(), 'content');
        Sanctum::actingAs($adviser);

        $this->decide(DecisionType::RecommendAccept, ['letters' => ['editors' => ['subject' => 'a', 'body' => 'b', 'libraryFileIds' => [$file->id]]]])->assertCreated();

        $copy = EditorialTask::sole()->headnote->files()->sole();
        $this->assertSame('Guide-REP.pdf', (string) $copy->name);
        $this->assertNotSame($file->path(), $copy->file->path);
        Storage::disk('local')->assertExists([$file->path(), $copy->file->path]);
        $this->assertSame(['Guide-REP.pdf'], $this->attachmentsOf($this->sentMail()->sole()));
    }

    public function test_a_recommendation_respects_who_wants_no_emails_about_discussions(): void
    {
        $this->inStage(WorkflowStage::Review);
        app(NotificationPreferences::class)->set($this->editor, $this->submission->context, NotificationType::NewTask, NotificationDelivery::App);
        $adviser = User::factory()->create()->fresh();
        $this->assign($adviser, $this->submission, Role::SectionEditor, ['recommend_only' => true]);
        Sanctum::actingAs($adviser);

        $this->decide(DecisionType::RecommendAccept, ['letters' => ['editors' => ['subject' => 'a', 'body' => 'b', 'cc' => ['office@example.org']]]])->assertCreated();

        $this->assertSame('office@example.org', $this->sentMail()->sole()->getCc()[0]->getAddress());
        $this->assertSame(1, UserNotification::where('user_id', $this->editor->id)->count());
    }

    public function test_a_recommendation_needs_somebody_who_decides(): void
    {
        $this->inStage(WorkflowStage::Review);
        $this->submission->stageAssignments()->where('user_id', $this->editor->id)->update(['recommend_only' => 1]);

        $this->getJson("$this->url/possibleDecisions")->assertOk()->assertJsonPath('data.0.obstacle.code', 'no_deciding_editor');
        $this->decide(DecisionType::RecommendDecline)->assertConflict();

        // Whose role has ended decides nothing.
        $former = User::factory()->create()->fresh();
        $this->assign($former, $this->submission, Role::SectionEditor);
        $this->getJson("$this->url/possibleDecisions")->assertOk()->assertJsonPath('data.0.obstacle', null);
        $former->memberships()->update(['date_end' => now()->subDay()]);
        $this->getJson("$this->url/possibleDecisions")->assertOk()->assertJsonPath('data.0.obstacle.code', 'no_deciding_editor');
    }

    public function test_the_authors_are_asked_for_the_fee(): void
    {
        $this->submission->context->update(['payments_enabled' => true, 'publication_fee' => 120, 'currency' => 'EUR', 'payment_plugin_name' => 'ManualPayment', 'manual_payment_instructions' => 'By letter']);
        $this->inStage(WorkflowStage::Review);

        $this->getJson("$this->url/possibleDecisions/accept")->assertOk()->assertJsonPath('data.fee', ['amount' => '120.00', 'currency' => 'EUR']);
        $this->decide(DecisionType::Accept)->assertUnprocessable()->assertJsonValidationErrors('requestFee');
        $this->decide(DecisionType::Accept, ['requestFee' => true])->assertCreated();

        $payment = OpenPayment::sole();
        $this->assertSame([PaymentType::Publication, '120.00', $this->submission->id], [$payment->payment_data->type, $payment->payment_data->amount, $payment->payment_data->itemId]);
        $this->assertSame([NotificationType::PaymentRequired], UserNotification::where('user_id', $this->author->id)->get()->pluck('type')->all());
        $this->assertCount(1, $this->sentMail('author@example.org'));
    }

    public function test_the_fee_can_be_waived(): void
    {
        $this->submission->context->update(['payments_enabled' => true, 'publication_fee' => 120, 'currency' => 'EUR', 'payment_plugin_name' => 'ManualPayment', 'manual_payment_instructions' => 'By letter']);
        $this->decide(DecisionType::SkipReview, ['requestFee' => false])->assertCreated();

        $this->getJson("$this->url/publicationFee")->assertOk()->assertJsonPath('data.status', 'waived')->assertJsonPath('data.isDue', false);
        $this->assertSame(0, OpenPayment::count() + UserNotification::where('user_id', $this->author->id)->count());
        $this->assertCount(0, $this->sentMail());
    }

    public function test_without_authors_nobody_is_said_to_be_told(): void
    {
        $this->assertStringContainsString('has been notified', $this->getJson("$this->url/possibleDecisions/skipReview")->json('data.completed.description'));
        $this->submission->stageAssignments()->where('user_id', $this->author->id)->delete();
        app(AccessResolver::class)->forget();

        $this->assertStringContainsString('Nobody was notified', $this->getJson("$this->url/possibleDecisions/skipReview")->assertOk()->json('data.completed.description'));
    }

    public function test_the_refusal_says_why(): void
    {
        $adviser = User::factory()->create()->fresh();
        $this->assign($adviser, $this->submission, Role::SectionEditor, ['recommend_only' => true]);

        foreach ([
            'The current role does not have access' => $this->author,
            'You must be assigned to this submission' => $this->userWithRole(Role::SectionEditor, $this->submission->context),
            'You do not have permission to record this decision' => $adviser,
        ] as $reason => $user) {
            Sanctum::actingAs($user);
            $this->assertStringContainsString($reason, $this->getJson("$this->url/possibleDecisions/skipReview")->assertForbidden()->json('detail'));
            $this->assertStringContainsString($reason, $this->decide(DecisionType::SkipReview)->assertForbidden()->json('detail'));
        }
    }

    public function test_who_can_decide(): void
    {
        $round = $this->inStage(WorkflowStage::Review);
        $reviewer = $this->userWithRole(Role::Reviewer, $this->submission->context);
        ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'submission_id' => $this->submission->id, 'reviewer_id' => $reviewer->id]);
        $assistant = User::factory()->create()->fresh();
        $this->assign($assistant, $this->submission, Role::Assistant);

        foreach ([$this->author, $reviewer, $assistant, $this->userWithRole(Role::SectionEditor, $this->submission->context)] as $user) {
            Sanctum::actingAs($user);
            $this->decide(DecisionType::Accept)->assertForbidden();
            $this->getJson("$this->url/possibleDecisions/accept")->assertForbidden();
        }

        Sanctum::actingAs($reviewer);
        $this->getJson("$this->url/decisions")->assertForbidden();
        $this->getJson("$this->url/possibleDecisions")->assertForbidden();

        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->submission->context));
        $this->getJson("$this->url/possibleDecisions")->assertOk()->assertJsonCount(6, 'data');

        $other = Submission::factory()->create();
        $this->getJson("/api/v2/journals/{$this->submission->context->path}/submissions/$other->id/possibleDecisions")->assertNotFound();
        $this->postJson("/api/v2/journals/{$this->submission->context->path}/submissions/$other->id/decisions", ['decision' => 'sendToReview'])->assertNotFound();
    }

    public function test_an_editor_who_is_the_author_does_not_learn_who_reviews(): void
    {
        $round = $this->inStage(WorkflowStage::Review);
        $this->assign($this->editor, $this->submission, Role::Author);
        $review = ReviewAssignment::factory()->create(['review_round_id' => $round->id, 'submission_id' => $this->submission->id, 'review_method' => ReviewMethod::Anonymous, 'date_confirmed' => now(), 'date_completed' => now(),
            'reviewer_id' => User::factory()->create(['family_name' => ['en' => 'Secretson']])->id]);

        $steps = $this->getJson("$this->url/possibleDecisions/accept")->assertOk()->assertJsonPath('data.letters.reviewers', null);
        $this->assertStringNotContainsString('Secretson', $steps->content());
        $refusal = $this->decide(DecisionType::Accept, ['letters' => ['reviewers' => ['subject' => 'a', 'body' => 'b', 'recipientIds' => [$review->reviewer_id]]]])->assertUnprocessable();
        $this->assertStringNotContainsString('Secretson', $refusal->content());
    }

    public function test_the_steps_have_templates_and_variables(): void
    {
        $data = $this->getJson("$this->url/possibleDecisions/initialDecline")->assertOk()->json('data');

        $this->assertSame('EDITOR_DECISION_INITIAL_DECLINE', $data['letters']['authors']['templates'][0]['key']);
        $this->assertNotEmpty($data['letters']['authors']['templates'][0]['body']['en']);
        $this->assertSame('Ana Silva', $data['letters']['authors']['variables']['en']['recipientName']);
        $this->assertSame('On moss', $data['letters']['authors']['variables']['en']['submissionTitle']);
        $this->assertNull($data['letters']['reviewers']);
        $this->assertNull($data['files']);
        $this->assertSame(['submission'], $data['letters']['authors']['attachableFileStages']);
    }

    public function test_the_list_needs_few_queries(): void
    {
        $count = function (int $more) {
            Decision::factory()->count($more)->create(['submission_id' => $this->submission->id, 'decision' => DecisionType::RequestRevisions, 'editor_id' => fn () => User::factory()]);

            return count($this->queriesOf(fn () => $this->getJson("$this->url/decisions")->assertOk()));
        };

        $count(1);
        $this->assertSame($count(2), $count(5));
    }

    /** @param array<string, mixed> $details */
    private function decide(DecisionType $type, array $details = []): TestResponse
    {
        app(AccessResolver::class)->forget();

        return $this->postJson("$this->url/decisions", ['decision' => lcfirst($type->name), ...$details]);
    }

    private function inStage(WorkflowStage $stage, SubmissionStatus $status = SubmissionStatus::Queued): ?ReviewRound
    {
        $this->submission->update(['stage_id' => $stage, 'status' => $status]);

        return $stage === WorkflowStage::Review
            ? ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'publication_id' => $this->submission->current_publication_id, 'round' => 1])
            : null;
    }

    /** @param array<string, mixed> $attributes */
    private function file(array $attributes = []): SubmissionFile
    {
        $file = SubmissionFile::factory()->create(['submission_id' => $this->submission->id, ...$attributes])->fresh();
        Storage::disk('local')->put($file->file->path, 'content');

        return $file;
    }

    private function upload(string $name, ?User $user = null): TemporaryFile
    {
        $upload = TemporaryFile::factory()->create(['user_id' => ($user ?? $this->editor)->id, 'original_file_name' => $name]);
        Storage::disk('local')->put($upload->path(), 'content');

        return $upload;
    }
}
