<?php

namespace Tests\Feature\Models;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\EditorialTaskStatus;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Enums\NotificationChannel;
use Pkp\Core\Enums\NotificationLevel;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\RecommendationType;
use Pkp\Core\Enums\ReviewAssignmentStatus;
use Pkp\Core\Enums\ReviewConsideration;
use Pkp\Core\Enums\ReviewFormElementType;
use Pkp\Core\Enums\ReviewRoundStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\TaskDueInterval;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Decision;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\NotificationOptOut;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\ReviewComment;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\ReviewerSuggestion;
use Pkp\Core\Models\ReviewForm;
use Pkp\Core\Models\ReviewFormElement;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\ReviewRoundAuthorResponse;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserNotification;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class WorkflowModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_decisions(): void
    {
        $round = ReviewRound::factory()->create(['status' => ReviewRoundStatus::PendingReviews]);
        $advice = Decision::factory()->inReview($round, DecisionType::RecommendDecline)->create();
        $accept = Decision::factory()->inReview($round)->create(['date_decided' => $advice->date_decided]);

        $found = Decision::findOrFail($accept->id);
        $this->assertSame(DecisionType::Accept, $found->decision);
        $this->assertSame(WorkflowStage::Review, $found->stage_id);
        $this->assertInstanceOf(CarbonImmutable::class, $found->date_decided);
        $this->assertTrue($found->submission->is($round->submission));
        $this->assertTrue($found->reviewRound->is($round));

        $this->assertSame([$accept->id, $advice->id], $round->decisions()->newestFirst()->pluck('edit_decision_id')->all());
        $this->assertSame([$advice->id], $round->submission->decisions()->recommendations()->pluck('edit_decision_id')->all());
        $this->assertSame([$accept->id], $round->submission->decisions()->recommendations(false)->pluck('edit_decision_id')->all());
        $this->assertSame(ReviewRoundStatus::PendingReviews, $round->fresh()->status);
    }

    public function test_the_authors_answer_a_review_round(): void
    {
        $round = ReviewRound::factory()->create(['is_author_response_requested' => true, 'date_author_response_requested' => '2026-03-01 10:00:00']);
        $response = ReviewRoundAuthorResponse::factory()->for($round)->create(['text' => ['en' => '<p>Thanks</p><script>x</script>']]);

        $round = ReviewRound::findOrFail($round->id);
        $this->assertTrue($round->is_author_response_requested);
        $this->assertSame('2026-03-01 10:00', $round->date_author_response_requested->format('Y-m-d H:i'));
        $this->assertSame('<p>Thanks</p>', $round->authorResponse->text->in('en'));
        $this->assertFalse($round->authorResponse->isConfirmed());

        $response->update(['date_confirmed' => now(), 'confirmation_changed_by_user_id' => 5]);
        $this->assertTrue($response->fresh()->isConfirmed());
        $this->assertSame(5, $response->fresh()->confirmation_changed_by_user_id);
    }

    /** @return array<string, array{array<string, mixed>, ReviewAssignmentStatus}> */
    public static function reviewAssignments(): array
    {
        $accepted = ['date_confirmed' => '2026-02-01'];
        $sent = [...$accepted, 'date_completed' => '2026-03-01'];

        return [
            'waiting' => [[], ReviewAssignmentStatus::AwaitingResponse],
            'answer due today' => [['date_response_due' => '2026-03-10 00:00:00'], ReviewAssignmentStatus::AwaitingResponse],
            'answer was due yesterday' => [['date_response_due' => '2026-03-09 00:00:00'], ReviewAssignmentStatus::ResponseOverdue],
            'no dates' => [['date_response_due' => null, 'date_due' => null], ReviewAssignmentStatus::AwaitingResponse],
            'asked again' => [['request_resent' => true, 'date_response_due' => '2026-03-10'], ReviewAssignmentStatus::RequestResent],
            'asked again without an answer' => [['request_resent' => true, 'date_response_due' => '2026-03-01'], ReviewAssignmentStatus::ResponseOverdue],
            'refused' => [['declined' => true, ...$accepted], ReviewAssignmentStatus::Declined],
            'withdrawn' => [['cancelled' => true], ReviewAssignmentStatus::Cancelled],
            'accepted' => [$accepted, ReviewAssignmentStatus::Accepted],
            'review due today' => [[...$accepted, 'date_due' => '2026-03-10'], ReviewAssignmentStatus::Accepted],
            'review was due yesterday' => [[...$accepted, 'date_due' => '2026-03-09'], ReviewAssignmentStatus::ReviewOverdue],
            'handed in' => [[...$sent, 'date_due' => '2026-02-20'], ReviewAssignmentStatus::Received],
            'opened' => [[...$sent, 'considered' => ReviewConsideration::Viewed], ReviewAssignmentStatus::Viewed],
            'confirmed' => [[...$sent, 'considered' => ReviewConsideration::Considered, 'date_considered' => '2026-03-02'], ReviewAssignmentStatus::Complete],
            'thanked' => [[...$sent, 'date_acknowledged' => '2026-03-03'], ReviewAssignmentStatus::Thanked],
            'confirmation taken back' => [[...$sent, 'considered' => ReviewConsideration::Unconsidered, 'date_considered' => '2026-03-02'], ReviewAssignmentStatus::Received],
            'taken back after thanks' => [[...$sent, 'considered' => ReviewConsideration::Unconsidered, 'date_acknowledged' => '2026-03-03'], ReviewAssignmentStatus::Viewed],
        ];
    }

    /** @param array<string, mixed> $attributes */
    #[DataProvider('reviewAssignments')]
    public function test_status_of_a_review_assignment(array $attributes, ReviewAssignmentStatus $status): void
    {
        $this->travelTo('2026-03-10 12:00:00');

        $review = ReviewAssignment::factory()->create($attributes)->fresh();

        $this->assertSame($status, $review->status());
        $this->assertSame($review->isConfirmedByEditor(), ReviewAssignment::query()->confirmedByEditor()->exists());
    }

    public function test_answers_to_a_review_form_keep_their_type(): void
    {
        $form = ReviewForm::factory()->create(['title' => ['en' => 'Form']]);
        $review = ReviewAssignment::factory()->for($form)->create();
        $boxes = ReviewFormElement::factory()->for($form)->choice(ReviewFormElementType::Checkboxes, 'a', 'b', 'c')->create(['seq' => 2]);
        $text = ReviewFormElement::factory()->for($form)->create(['seq' => 1]);
        // As it looks after option 1 was deleted.
        $menu = ReviewFormElement::factory()->for($form)->create(['seq' => 3, 'element_type' => ReviewFormElementType::Dropdown, 'possible_responses' => ['en' => [0 => 'yes', 2 => 'no']]]);

        foreach ([[$boxes, ['0', 2]], [$text, 'Good'], [$menu, 2]] as [$element, $value]) {
            $review->formResponses()->create(['review_form_element_id' => $element->id, 'response_value' => $value]);
        }

        $this->assertSame([$text->id, $boxes->id, $menu->id], $form->elements->modelKeys());
        $this->assertSame([0 => 'yes', 2 => 'no'], $form->elements->last()->possible_responses->in('en'));
        $this->assertTrue($form->elements->last()->element_type->hasOptions());

        $values = $review->formResponses()->with('element')->get()->mapWithKeys(fn ($response) => [$response->element->id => $response->response_value]);
        $this->assertSame([0, 2], $values[$boxes->id]);
        $this->assertSame('Good', $values[$text->id]);
        $this->assertSame(2, $values[$menu->id]);
        $this->assertSame(['object', 'string', 'int'], DB::table('review_form_responses')->orderBy('review_form_response_id')->pluck('response_type')->all());

        $this->assertTrue($form->context->reviewForms()->active()->sole()->is($form));
        $this->assertTrue($form->isInUse());
        $review->update(['declined' => true]);
        $this->assertFalse($form->isInUse());
    }

    public function test_recommendation_and_comments_of_a_review(): void
    {
        $recommendation = ReviewerRecommendation::factory()->create(['type' => RecommendationType::RevisionsRequested]);
        $this->assertFalse($recommendation->isInUse());
        $review = ReviewAssignment::factory()->for($recommendation, 'recommendation')->create();
        ReviewComment::factory()->for($review)->create(['comments' => '<p onclick="x()">For the author</p>']);
        ReviewComment::factory()->for($review)->create(['viewable' => false]);
        $other = ReviewComment::factory()->for($review)->create();
        DB::table('submission_comments')->where('comment_id', $other->id)->update(['comment_type' => 3]);

        $this->assertTrue($recommendation->isInUse());
        $this->assertSame(RecommendationType::RevisionsRequested, $review->fresh()->recommendation->type);
        $this->assertTrue($recommendation->context->reviewerRecommendations()->active()->exists());

        $this->assertCount(2, $review->comments);
        $comment = $review->comments()->forAuthor()->sole();
        $this->assertSame('<p>For the author</p>', $comment->comments);
        $this->assertSame(Role::Reviewer, $comment->role_id);
        $this->assertTrue($comment->author->is($review->reviewer));
    }

    public function test_reviewer_suggestions(): void
    {
        $suggestion = ReviewerSuggestion::factory()->create(['given_name' => ['en' => 'Ada'], 'family_name' => ['en' => 'Lovelace']]);

        $this->assertSame('Ada Lovelace', $suggestion->fresh()->name());
        $this->assertSame(1, $suggestion->submission->reviewerSuggestions()->pending()->count());
        $suggestion->update(['approved_at' => now(), 'reviewer_id' => User::factory()->create()->id]);
        $this->assertTrue($suggestion->fresh()->isApproved());
        $this->assertSame(0, $suggestion->submission->reviewerSuggestions()->pending()->count());
    }

    public function test_tasks_and_discussions(): void
    {
        $submission = Submission::factory()->create();
        $user = User::factory()->create();
        $discussion = $submission->tasks()->create(['type' => EditorialTaskType::Discussion, 'stage_id' => WorkflowStage::Review, 'title' => 'Hello']);
        $task = EditorialTask::factory()->for($submission)->task()->withParticipant($user, responsible: true)->create();
        $task->notes()->create(['contents' => 'Please', 'is_headnote' => true, 'user_id' => $user->id]);
        $task->notes()->create(['contents' => 'Done', 'user_id' => $user->id]);

        $this->assertSame(EditorialTaskStatus::InProgress, $discussion->fresh()->status());
        $this->assertSame(EditorialTaskStatus::Pending, $task->fresh()->status());
        $this->assertNotNull($task->fresh()->created_at);
        $this->assertSame(['Please', 'Done'], $task->notes->pluck('contents')->all());
        $this->assertSame('Please', EditorialTask::with('headnote')->findOrFail($task->id)->headnote->contents);
        $this->assertTrue($task->notes()->with('owner')->first()->owner->is($task));
        $this->assertTrue($user->tasks()->sole()->is($task));
        $this->assertTrue($task->participants->sole()->is_responsible);

        $task->update(['date_started' => now()]);
        $this->assertSame(EditorialTaskStatus::InProgress, $task->fresh()->status());
        $task->update(['closed' => true, 'date_closed' => now()]);
        $this->assertSame(EditorialTaskStatus::Closed, $task->fresh()->status());
        $this->assertSame([$discussion->id], $submission->tasks()->open()->pluck('edit_task_id')->all());
    }

    public function test_task_templates(): void
    {
        $journal = Journal::factory()->create();
        $group = UserGroup::factory()->for($journal)->create();
        $free = EditorialTaskTemplate::factory()->for($journal)->create(['due_interval' => TaskDueInterval::OneAndAHalfMonths]);
        $restricted = EditorialTaskTemplate::factory()->for($journal)->create(['restrict_to_user_groups' => true, 'description' => ['en' => '<p><a href="{$submissionUrl}">{$submissionTitle}</a></p>']]);
        $restricted->userGroups()->attach($group);

        $this->assertSame('2026-02-16', CarbonImmutable::parse('2026-01-01')->add($free->fresh()->due_interval->interval())->format('Y-m-d'));
        $this->assertSame(EditorialTaskType::Discussion, $free->fresh()->type);
        $this->assertSame('<p><a href="{$submissionUrl}">{$submissionTitle}</a></p>', $restricted->fresh()->description->in('en'));
        $this->assertTrue($group->taskTemplates->sole()->is($restricted));
        $this->assertSame([$free->id], $journal->taskTemplates()->usableBy([])->pluck('edit_task_template_id')->all());
        $this->assertCount(2, $journal->taskTemplates()->usableBy([$group->id])->get());
    }

    public function test_notifications(): void
    {
        $user = User::factory()->create();
        $review = ReviewAssignment::factory()->create();
        $notification = UserNotification::factory()->for($user)->for($review, 'owner')->create(['type' => NotificationType::ReviewAssignment, 'contents' => 'Text']);

        $found = $user->notifications()->unread()->sole();
        $this->assertSame(NotificationType::ReviewAssignment, $found->type);
        $this->assertSame(NotificationLevel::Task, $found->level);
        $this->assertSame('Text', $found->contents);
        $this->assertTrue($found->owner->is($review));
        $found->update(['date_read' => now()]);
        $this->assertFalse($user->notifications()->unread()->exists());

        // A type that is gone does no harm and is kept.
        DB::table('notifications')->update(['type' => 0x1000009]);
        $old = $notification->fresh();
        $this->assertNull($old->type);
        $old->update(['date_read' => null]);
        $this->assertSame(0x1000009, (int) DB::table('notifications')->value('type'));

        NotificationOptOut::factory()->for($user)->create();
        $optOut = $user->notificationOptOuts->sole();
        $this->assertSame(NotificationChannel::Email, $optOut->setting_name);
        $this->assertSame(NotificationType::NewAnnouncement, $optOut->setting_value);
        $this->assertTrue($user->notificationOptOuts()->where('setting_value', (string) NotificationType::NewAnnouncement->value)->exists());
    }

    public function test_logs(): void
    {
        $submission = Submission::factory()->create();
        $user = User::factory()->create();
        $task = EditorialTask::factory()->for($submission)->create();

        $submission->eventLog()->create([
            'event_type' => SubmissionLogEvent::FileUploaded, 'message' => 'submission.event.fileUploaded', 'user_id' => $user->id,
            'file_stage' => FileStage::ReviewFile, 'filename' => ['en' => 'a.pdf'], 'data' => ['changes' => [1]], 'task_date_due_old' => '2026-01-02 00:00:00',
        ]);
        $task->eventLog()->create(['event_type' => TaskLogEvent::Created, 'message' => 'x', 'user_group_names' => ['en' => ['Editor', 'Author']], 'task_type' => EditorialTaskType::Task]);

        $entry = $submission->eventLog()->with(['owner', 'user'])->sole();
        $this->assertSame(SubmissionLogEvent::FileUploaded, $entry->event_type);
        $this->assertSame(FileStage::ReviewFile, $entry->file_stage);
        $this->assertSame('a.pdf', (string) $entry->filename);
        $this->assertSame(['changes' => [1]], $entry->data);
        $this->assertSame('2026-01-02', $entry->task_date_due_old->format('Y-m-d'));
        $this->assertFalse($entry->is_translated);
        $this->assertTrue($entry->owner->is($submission));
        $this->assertTrue($entry->user->is($user));

        $entry = $task->eventLog()->sole();
        $this->assertSame(TaskLogEvent::Created, $entry->event_type);
        $this->assertSame(['Editor', 'Author'], $entry->user_group_names->in('en'));
        $this->assertSame(EditorialTaskType::Task, $entry->task_type);

        $email = EmailLogEntry::factory()->for($submission, 'owner')->create();
        $email->recipientUsers()->attach($user);
        $email = $submission->emailLog()->with('recipientUsers')->sole();
        $this->assertSame(EmailLogEvent::EditorToAuthor, $email->event_type);
        $this->assertTrue($email->recipientUsers->sole()->is($user));
    }
}
