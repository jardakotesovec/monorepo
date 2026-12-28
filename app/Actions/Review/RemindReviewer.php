<?php

namespace App\Actions\Review;

use App\Activity\ActivityLog;
use App\Enums\SubmissionLogEvent;
use App\Mail\Reviews\AutomaticResponseReminder;
use App\Mail\Reviews\AutomaticReviewReminder;
use App\Mail\Reviews\ReviewReminder;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\Review\Notice;
use App\Review\ReviewAction;
use Illuminate\Support\Facades\Mail;

/** Reminds a reviewer that an answer or the review is missing. */
final readonly class RemindReviewer
{
    public function __construct(private ChangeReview $change, private ActivityLog $log) {}

    public function byEditor(ReviewAssignment $review, User $editor, Notice $notice): void
    {
        $this->change->handle($review, ReviewAction::Remind, function () use ($review, $editor, $notice) {
            $review->update(['date_reminded' => now(), 'reminder_was_automatic' => false]);
            $notice->send(new ReviewReminder($review), $review->reviewer);

            $this->log->record($review->submission, SubmissionLogEvent::ReviewerReminded, $editor, [
                ...$this->describe($review),
                'sender_id' => $editor->id,
                'sender_name' => [app()->getLocale() => $editor->name()],
            ]);
        });
    }

    /** Whether it is time for it is known to SendReviewReminders. */
    public function automatically(ReviewAssignment $review): void
    {
        $review->update(['date_reminded' => now(), 'reminder_was_automatic' => true]);
        Mail::to($review->reviewer)->send($review->date_confirmed === null
            ? new AutomaticResponseReminder($review)
            : new AutomaticReviewReminder($review));

        $this->log->record($review->submission, SubmissionLogEvent::ReviewerRemindedAutomatically, null, $this->describe($review));
    }

    /** @return array<string, mixed> */
    private function describe(ReviewAssignment $review): array
    {
        return [
            'recipient_id' => $review->reviewer_id,
            'recipient_name' => $review->reviewer->name(),
            'review_assignment_id' => $review->id,
            'submission_id' => $review->submission_id,
            'stage_id' => $review->stage_id,
        ];
    }
}
