<?php

namespace Tests\Feature\Review;

use Illuminate\Support\Facades\Event;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\ReviewerAssigned;
use Pkp\Core\Events\ReviewerWithdrawn;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\ReviewFormResponse;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\UserNotification;
use Pkp\Core\Notifications\UnsubscribeLink;

final class ReviewAssignmentApiTest extends ReviewTestCase
{
    public function test_an_editor_asks_a_reviewer(): void
    {
        Event::fake([ReviewerAssigned::class]);
        $reviewer = $this->reviewer();
        $files = SubmissionFile::factory()->count(2)->inStage(FileStage::ReviewFile)->create(['submission_id' => $this->submission->id]);
        $this->round->files()->attach($files->pluck('submission_file_id'), ['submission_id' => $this->submission->id, 'stage_id' => WorkflowStage::Review->value]);

        $id = $this->postJson("$this->url/reviewAssignments", [
            'reviewRoundId' => $this->round->id,
            'reviewerId' => $reviewer->id,
            'responseDueDate' => now()->addDays(3)->toDateString(),
            'dueDate' => now()->addDays(9)->toDateString(),
            'reviewMethod' => 'anonymous',
            'fileIds' => [$files[1]->id],
            'message' => ['subject' => 'Please help', 'body' => '<p>Dear {$recipientName}, {$reviewAssignmentUrl}</p>'],
        ])
            ->assertCreated()
            ->assertJsonPath('data.reviewer.name', 'Rita Reviewer')
            ->assertJsonPath('data.status', 'awaitingResponse')
            ->assertJsonPath('data.reviewMethod', 'anonymous')
            ->assertJsonPath('data.responseDueDate', now()->addDays(3)->toDateString())
            ->assertJsonPath('data.fileIds', [$files[1]->id])
            ->assertJsonPath('data.availableActions', ['edit', 'unassign', 'answer', 'editReview', 'message'])
            ->json('data.id');

        $mail = $this->sentMail('reviewer@example.org')->sole();
        $this->assertSame('Please help', $mail->getSubject());
        $this->assertStringContainsString('Dear Rita Reviewer', $mail->getHtmlBody());
        $this->assertSame(ReviewRoundStatus::PendingReviews, $this->round->fresh()->status);
        $this->assertSame(NotificationType::ReviewAssignment, UserNotification::where('user_id', $reviewer->id)->sole()->type);
        $this->assertSame(SubmissionLogEvent::ReviewerAssigned, $this->submission->eventLog()->sole()->event_type);
        Event::assertDispatched(fn (ReviewerAssigned $event) => $event->review->id === $id);
    }

    public function test_what_is_left_out_comes_from_the_journal(): void
    {
        $form = ReviewForm::factory()->create(['assoc_id' => $this->journal->id, 'is_active' => true]);
        $this->submission->currentPublication()->first()->section()->first()?->update(['review_form_id' => $form->id]);
        $file = SubmissionFile::factory()->inStage(FileStage::ReviewFile)->create(['submission_id' => $this->submission->id]);
        // What another reviewer attached is not for this one.
        $attachment = SubmissionFile::factory()->inStage(FileStage::ReviewAttachment)->create(['submission_id' => $this->submission->id]);
        $this->round->files()->attach([$file->id, $attachment->id], ['submission_id' => $this->submission->id, 'stage_id' => WorkflowStage::Review->value]);
        $reviewer = $this->reviewer();
        $this->postJson("$this->url/reviewAssignments", ['reviewRoundId' => $this->round->id, 'reviewerId' => $reviewer->id, 'fileIds' => [$attachment->id]])
            ->assertJsonValidationErrors('fileIds.0');

        // The interface is there in French, but nothing is written in it.
        $this->journal->update(['supported_locales' => ['en', 'fr_CA'], 'supported_form_locales' => ['en']]);
        $defaults = $this->getJson("$this->url/reviewRounds/{$this->round->id}/newAssignment?reviewerId=$reviewer->id")
            ->assertOk()
            ->assertJsonPath('data.letter.variables', fn (array $variables) => array_keys($variables) === ['en'])
            ->assertJsonPath('data.responseDueDate', today()->addWeeks(2)->toDateString())
            ->assertJsonPath('data.dueDate', today()->addWeeks(5)->toDateString())
            ->assertJsonPath('data.files.*.id', [$file->id])
            ->assertJsonPath('data.reviewForms.0.id', $form->id)
            ->assertJsonCount(1, 'data.userGroups')
            ->assertJsonPath('data.letter.templates.0.key', 'REVIEW_REQUEST')
            ->assertJsonPath('data.letter.variables.en.recipientName', 'Rita Reviewer')
            // Whether the reviewer may know them depends on the method that is not chosen yet.
            ->assertJsonMissingPath('data.letter.variables.en.authors')
            ->assertJsonMissingPath('data.letter.variables.en.reviewAssignmentUrl')
            ->json('data');

        $this->postJson("$this->url/reviewAssignments", ['reviewRoundId' => $this->round->id, 'reviewerId' => $reviewer->id, 'notify' => false])
            ->assertCreated()
            ->assertJsonPath('data.dueDate', $defaults['dueDate'])
            ->assertJsonPath('data.reviewMethod', $defaults['reviewMethod'])
            ->assertJsonPath('data.reviewFormId', $defaults['reviewFormId'])
            ->assertJsonPath('data.fileIds', [$file->id]);
        $this->assertCount(0, $this->sentMail());
    }

    public function test_the_editor_does_not_help_a_reviewer_to_know_the_authors(): void
    {
        $this->postJson("$this->url/reviewAssignments", [
            'reviewRoundId' => $this->round->id, 'reviewerId' => $this->reviewer()->id, 'reviewMethod' => 'doubleAnonymous',
            'message' => ['subject' => 'By {$authorsShort}', 'body' => '<p>By {$authors}</p>'],
        ])->assertCreated();

        $mail = $this->sentMail('reviewer@example.org')->sole();
        $this->assertStringNotContainsString('Silva', $mail->getSubject().$mail->getHtmlBody());
    }

    public function test_the_input_of_a_new_assignment_is_checked(): void
    {
        $other = Submission::factory()->create(['context_id' => $this->journal->id, 'stage_id' => WorkflowStage::Review]);
        $reviewer = $this->reviewer();
        $valid = ['reviewRoundId' => $this->round->id, 'reviewerId' => $reviewer->id];
        $wrong = [
            'reviewRoundId' => ReviewRound::factory()->create(['submission_id' => $other->id])->id,
            'reviewerId' => $this->userWithRole(Role::Reviewer, null)->id,
            'reviewMethod' => 'secret',
            'reviewFormId' => ReviewForm::factory()->create(['is_active' => true])->id,
            'fileIds.0' => [SubmissionFile::factory()->inStage(FileStage::ReviewFile)->create(['submission_id' => $other->id])->id],
            'dueDate' => '2026-02-31',
            'message.body' => ['subject' => 'x', 'body' => '<p></p>'],
        ];

        foreach ($wrong as $key => $value) {
            $this->postJson("$this->url/reviewAssignments", [...$valid, strtok($key, '.') => $value])->assertJsonValidationErrors($key);
        }

        $this->postJson("$this->url/reviewAssignments", [...$valid, 'reviewFormId' => ReviewForm::factory()->create(['assoc_id' => $this->journal->id, 'is_active' => false])->id])
            ->assertJsonValidationErrors('reviewFormId');
        $this->postJson("$this->url/reviewAssignments", [...$valid, 'responseDueDate' => '2030-01-02', 'dueDate' => '2030-01-01'])->assertJsonValidationErrors('dueDate');
        // The other date is that of the journal.
        $this->postJson("$this->url/reviewAssignments", [...$valid, 'dueDate' => today()->addDay()->toDateString()])->assertJsonValidationErrors('dueDate');
        $this->assertSame(0, ReviewAssignment::count());
    }

    public function test_only_reviewers_who_are_not_involved_can_be_asked(): void
    {
        $ask = fn ($user) => $this->postJson("$this->url/reviewAssignments", ['reviewRoundId' => $this->round->id, 'reviewerId' => $user->id]);
        $reviewer = $this->reviewer();

        $ask($this->userWithRole(Role::Reader, $this->journal))->assertConflict()->assertJsonPath('code', 'not_a_reviewer');
        $this->giveRole($this->author, Role::Reviewer, $this->journal);
        $ask($this->author)->assertConflict()->assertJsonPath('code', 'is_author');
        $ask($reviewer)->assertCreated();
        $ask($reviewer)->assertConflict()->assertJsonPath('code', 'already_assigned');

        ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 2]);
        $ask($this->reviewer('Second', 'second@example.org'))->assertConflict()->assertJsonPath('code', 'round_is_over');
        $this->assertSame(1, ReviewAssignment::count());
    }

    public function test_the_suggestion_of_the_authors_is_approved(): void
    {
        $suggestion = ReviewerSuggestion::factory()->create(['submission_id' => $this->submission->id, 'email' => 'Reviewer@Example.org']);
        $reviewer = $this->reviewer();

        $this->postJson("$this->url/reviewAssignments", ['reviewRoundId' => $this->round->id, 'reviewerId' => $reviewer->id])->assertCreated();

        $this->assertTrue($suggestion->refresh()->isApproved());
        $this->assertSame($reviewer->id, $suggestion->reviewer_id);
        $this->assertSame($this->editor->id, $suggestion->approver_id);
    }

    public function test_the_list_needs_no_more_queries_when_it_is_longer(): void
    {
        $this->submitted();
        $this->assertSameQueries("$this->url/reviewAssignments", function () {
            foreach (range(1, 4) as $i) {
                $this->submitted();
            }
        });
        $this->getJson("$this->url/reviewAssignments")->assertJsonCount(5, 'data');

        $second = ReviewRound::factory()->create(['submission_id' => $this->submission->id, 'round' => 2]);
        $this->getJson("$this->url/reviewAssignments?reviewRoundId=$second->id")->assertOk()->assertJsonCount(0, 'data');
        $this->getJson("$this->url/reviewAssignments?reviewRoundId=".ReviewRound::factory()->create()->id)->assertJsonValidationErrors('reviewRoundId');
    }

    public function test_new_conditions_are_told_to_the_reviewer(): void
    {
        $review = $this->review(['date_response_due' => '2030-01-10', 'date_due' => '2030-02-10']);

        $this->patchJson("$this->url/reviewAssignments/$review->id", ['isReviewPubliclyVisible' => true])->assertOk()->assertJsonPath('data.isReviewPubliclyVisible', true);
        $this->assertCount(0, $this->sentMail());

        $this->patchJson("$this->url/reviewAssignments/$review->id", ['dueDate' => '2030-03-10', 'reviewMethod' => 'open'])
            ->assertOk()->assertJsonPath('data.dueDate', '2030-03-10')->assertJsonPath('data.reviewMethod', 'open');
        $this->assertCount(1, $this->sentMail());

        $this->patchJson("$this->url/reviewAssignments/$review->id", ['dueDate' => '2030-01-01'])->assertJsonValidationErrors('dueDate');
        $this->patchJson("$this->url/reviewAssignments/$review->id", ['reviewerId' => $this->editor->id])->assertJsonValidationErrors('reviewerId');
    }

    public function test_who_unsubscribes_from_news_about_changes_gets_no_more_emails_of_them(): void
    {
        $review = $this->review();
        $url = "$this->url/reviewAssignments/$review->id";
        $this->patchJson($url, ['dueDate' => '2030-03-10'])->assertOk();
        $this->assertCount(1, $this->sentMail());

        $this->get(UnsubscribeLink::to($review->reviewer, NotificationType::ReviewAssignmentUpdated, $this->journal))
            ->assertOk()->assertSee(__('notification.type.reviewAssignmentUpdated'));
        $this->post(UnsubscribeLink::to($review->reviewer, NotificationType::ReviewAssignmentUpdated, $this->journal), ['types' => [NotificationType::ReviewAssignmentUpdated->value]])->assertOk();

        $this->patchJson($url, ['dueDate' => '2030-03-11'])->assertOk();
        $this->assertCount(1, $this->sentMail());
    }

    public function test_another_form_throws_away_the_answers_unless_the_review_is_there(): void
    {
        $question = ReviewFormElement::factory()->for(ReviewForm::factory()->create(['assoc_id' => $this->journal->id, 'is_active' => false]))->create();
        $review = $this->accepted(['review_form_id' => $question->review_form_id]);
        ReviewFormResponse::factory()->create(['review_id' => $review->id, 'review_form_element_id' => $question->id, 'response_value' => 'So far']);

        // It is not active any more, but this review has it.
        $this->patchJson("$this->url/reviewAssignments/$review->id", ['reviewFormId' => $question->review_form_id])->assertOk();
        $this->assertSame(1, $review->formResponses()->count());
        $this->patchJson("$this->url/reviewAssignments/$review->id", ['reviewFormId' => null])->assertOk()->assertJsonPath('data.reviewFormId', null);
        $this->assertSame(0, $review->formResponses()->count());

        $done = $this->submitted(['review_form_id' => $question->review_form_id]);
        $this->patchJson("$this->url/reviewAssignments/$done->id", ['reviewFormId' => null])->assertConflict()->assertJsonPath('code', 'review_submitted');
    }

    public function test_a_request_without_an_answer_is_taken_back_completely(): void
    {
        Event::fake([ReviewerWithdrawn::class]);
        $review = $this->review();
        ReviewComment::factory()->create(['assoc_id' => $review->id, 'submission_id' => $this->submission->id]);

        $this->postJson("$this->url/reviewAssignments/$review->id/cancel")->assertConflict()->assertJsonPath('code', 'review_state');
        $this->postJson("$this->url/reviewAssignments/$review->id/unassign")->assertNoContent();

        $this->assertSame(0, ReviewAssignment::count());
        $this->assertSame(0, ReviewComment::count());
        $this->assertCount(1, $this->sentMail($review->reviewer->email));
        $this->assertSame(ReviewRoundStatus::PendingReviewers, $this->round->fresh()->status);
        Event::assertDispatched(ReviewerWithdrawn::class);
    }

    public function test_a_review_that_was_agreed_on_is_cancelled_and_reinstated(): void
    {
        $review = $this->accepted();
        $url = "$this->url/reviewAssignments/$review->id";

        $this->postJson("$url/unassign")->assertConflict();
        $this->postJson("$url/cancel", ['notify' => false])->assertOk()
            ->assertJsonPath('data.status', 'cancelled')
            ->assertJsonPath('data.availableActions', ['reinstate', 'message']);
        $this->assertCount(0, $this->sentMail());
        $this->postJson("$url/reinstate")->assertOk()->assertJsonPath('data.status', 'accepted')->assertJsonPath('data.cancelledAt', null);
        $this->assertCount(1, $this->sentMail($review->reviewer->email));
    }

    public function test_who_declined_can_be_asked_again(): void
    {
        $review = $this->review(['declined' => true, 'date_confirmed' => now(), 'date_response_due' => now()->subDay()]);
        $url = "$this->url/reviewAssignments/$review->id";

        $this->getJson($url)->assertJsonPath('data.availableActions', ['edit', 'cancel', 'resend', 'message']);
        $this->patchJson($url, ['dueDate' => '2031-01-01'])->assertOk();
        $this->assertCount(0, $this->sentMail(), 'what somebody has declined does not concern them');
        $this->postJson("$url/cancel", ['notify' => false])->assertOk()->assertJsonPath('data.status', 'cancelled')->assertJsonPath('data.availableActions', ['reinstate', 'message']);
        $this->postJson("$url/reinstate", ['notify' => false])->assertOk()->assertJsonPath('data.status', 'declined');
        $this->postJson("$url/resend")->assertJsonValidationErrors(['responseDueDate', 'dueDate']);
        $this->getJson("$url/letters/resend")->assertOk()->assertJsonMissingPath('data.variables.en.reviewDueDate');
        $this->postJson("$url/resend", ['responseDueDate' => now()->addWeek()->toDateString(), 'dueDate' => now()->addWeeks(2)->toDateString()])
            ->assertOk()->assertJsonPath('data.status', 'requestResent')->assertJsonPath('data.answeredAt', null);
        $this->assertCount(1, $this->sentMail($review->reviewer->email));
    }

    public function test_a_late_reviewer_is_reminded(): void
    {
        $review = $this->accepted(['date_due' => today()]);
        $url = "$this->url/reviewAssignments/$review->id";

        // The day itself still counts.
        $this->postJson("$url/remind")->assertConflict();
        $this->travel(1)->days();
        $this->getJson($url)->assertJsonPath('data.status', 'reviewOverdue')->assertJsonFragment(['remind']);
        // The text goes to a reviewer who must not know the authors.
        $letter = $this->getJson("$url/letters/remind")->assertOk()->assertJsonPath('data.templates.0.key', 'REVIEW_REMIND')->assertJsonFragment(['name' => 'reviewDueDate'])->getContent();
        $this->assertStringNotContainsString('Silva', $letter);
        $this->getJson("$url/letters/sing")->assertNotFound();
        $this->postJson("$url/remind", ['message' => ['subject' => 'Late', 'body' => '<p>Please</p>']])->assertOk()->assertJsonPath('data.wasRemindedAutomatically', false);
        $this->assertSame('Late', $this->sentMail($review->reviewer->email)->sole()->getSubject());
    }

    public function test_a_reviewer_is_thanked_after_the_review_is_confirmed(): void
    {
        $this->freezeSecond();
        $review = $this->submitted();
        $url = "$this->url/reviewAssignments/$review->id";

        $this->postJson("$url/thank")->assertConflict();
        $review->update(['considered' => ReviewConsideration::Considered, 'date_considered' => now()]);
        $this->postJson("$url/thank", ['notify' => false])->assertOk()->assertJsonPath('data.status', 'thanked')->assertJsonPath('data.thankedAt', now()->toIso8601String());
        $this->assertCount(0, $this->sentMail());
    }

    public function test_an_editor_writes_to_a_reviewer(): void
    {
        $review = $this->review();

        $this->postJson("$this->url/reviewAssignments/$review->id/message")->assertJsonValidationErrors('message');
        $this->postJson("$this->url/reviewAssignments/$review->id/message", ['message' => ['subject' => 'Hello', 'body' => '<p>A question</p>']])->assertNoContent();
        $this->assertSame('Hello', $this->sentMail($review->reviewer->email)->sole()->getSubject());
        $this->assertSame(1, $this->submission->emailLog()->count());
    }

    /** @return array<string, array{Role, bool, bool}> role, manages the reviewers, may speak for them */
    public static function people(): array
    {
        return [
            'manager' => [Role::Manager, true, true],
            'editor' => [Role::SectionEditor, true, true],
            'assistant' => [Role::Assistant, true, false],
            'author' => [Role::Author, false, false],
            'reviewer' => [Role::Reviewer, false, false],
            'reader' => [Role::Reader, false, false],
        ];
    }

    #[DataProvider('people')]
    public function test_the_reviewers_are_for_the_editors(Role $role, bool $manages, bool $speaks): void
    {
        $review = $this->accepted();
        $user = $this->userWithRole($role, $this->journal);

        if (in_array($role, [Role::SectionEditor, Role::Assistant, Role::Author], true)) {
            $this->assign($user, $this->submission, $role);
        } elseif ($role === Role::Reviewer) {
            $this->review([], $user);
        }

        $this->actAs($user);
        $review->update(['date_confirmed' => null]);
        $managed = $manages ? 200 : 403;
        $spoken = $speaks ? 200 : 403;
        $url = "$this->url/reviewAssignments";

        $this->getJson($url)->assertStatus($managed);
        $this->getJson("$url/$review->id")->assertStatus($managed);
        $this->getJson("$url/$review->id/review")->assertStatus($managed);
        $this->getJson("$this->url/reviewerCandidates?reviewRoundId={$this->round->id}")->assertStatus($managed);
        $this->getJson("$this->url/reviewRounds/{$this->round->id}/newAssignment")->assertStatus($managed);
        $this->patchJson("$url/$review->id", [])->assertStatus($managed);
        $this->postJson("$url/$review->id/respond", ['isAccepted' => true])->assertStatus($spoken);
        $this->patchJson("$url/$review->id/review", ['commentForAuthor' => 'x'])->assertStatus($spoken);
        $this->postJson("$url", [])->assertStatus($manages ? 422 : 403);
        $this->postJson("$this->url/reviewerCandidates", [])->assertStatus($speaks ? 422 : 403);
        $this->postJson("$url/$review->id/unassign")->assertStatus($manages ? ($speaks ? 409 : 204) : 403);
    }

    public function test_reviews_of_other_submissions_are_not_found(): void
    {
        $other = ReviewAssignment::factory()->create();

        $this->getJson("$this->url/reviewAssignments/$other->id")->assertNotFound();
        $this->postJson("$this->url/reviewAssignments/$other->id/confirm")->assertNotFound();
        $this->getJson("$this->url/reviewRounds/$other->review_round_id")->assertNotFound();
        $this->getJson("/api/v2/journals/{$other->submission->context->path}/submissions/$other->submission_id/reviewAssignments/$other->id")->assertForbidden();
    }

    public function test_nothing_can_be_done_for_a_submission_that_has_moved_on(): void
    {
        $review = $this->accepted();
        $this->submission->update(['stage_id' => WorkflowStage::Copyediting]);

        $this->getJson("$this->url/reviewAssignments/$review->id")->assertOk()->assertJsonPath('data.availableActions', ['edit', 'cancel', 'message']);
        $this->patchJson("$this->url/reviewAssignments/$review->id/review", ['commentForAuthor' => 'Late'])->assertConflict();
    }

    public function test_a_method_that_hides_the_authors_is_not_the_first_one(): void
    {
        $this->journal->update(['default_review_mode' => ReviewMethod::Anonymous]);

        $this->getJson("$this->url/reviewRounds/{$this->round->id}/newAssignment")->assertOk()
            ->assertJsonPath('data.reviewMethod', 'anonymous')->assertJsonPath('data.letter', null);
    }
}
