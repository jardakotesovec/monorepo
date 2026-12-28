<?php

namespace App\Listeners;

use App\Enums\NotificationType;
use App\Events\ReviewRequestAnswered;
use App\Events\ReviewSubmitted;
use App\Mail\Reviews\ReviewAccepted;
use App\Mail\Reviews\ReviewCompleted;
use App\Mail\Reviews\ReviewDeclined;
use App\Notifications\Notifier;
use App\Review\ReviewEditors;
use Illuminate\Support\Facades\Mail;

/** What the editors of a submission hear from its reviewers. */
final readonly class TellEditorsAboutReviews
{
    public function __construct(private Notifier $notifier) {}

    public function handleReviewRequestAnswered(ReviewRequestAnswered $event): void
    {
        $review = $event->review;
        $journal = $review->submission->journal;
        $editors = ReviewEditors::of($review->submission);
        // Somebody has to know, even if nobody is assigned.
        $recipients = $editors->isNotEmpty() ? $editors->all() : array_filter([$journal->contact_email]);

        foreach ($recipients as $recipient) {
            $mail = ($review->declined ? new ReviewDeclined($review) : new ReviewAccepted($review))->sentBy($review->reviewer);

            if ($event->message) {
                $mail->written($event->message['subject'], $event->message['body']);
            }

            Mail::to($recipient)->send($mail);
        }
    }

    public function handleReviewSubmitted(ReviewSubmitted $event): void
    {
        // An editor who hands in a review for somebody else needs no email about it.
        $editors = ReviewEditors::of($event->review->submission)->reject(fn ($editor) => $editor->is($event->actor));

        $this->notifier->send(NotificationType::ReviewerComment, $event->review->submission->journal, $editors, $event->review,
            mail: fn () => new ReviewCompleted($event->review));
    }
}
