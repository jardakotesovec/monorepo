<?php

namespace Pkp\Core\Listeners;

use Illuminate\Support\Facades\Mail;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Events\ReviewRequestAnswered;
use Pkp\Core\Events\ReviewSubmitted;
use Pkp\Core\Mail\Reviews\ReviewAccepted;
use Pkp\Core\Mail\Reviews\ReviewCompleted;
use Pkp\Core\Mail\Reviews\ReviewDeclined;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Review\ReviewEditors;

/** What the editors of a submission hear from its reviewers. */
final readonly class TellEditorsAboutReviews
{
    public function __construct(private Notifier $notifier) {}

    public function handleReviewRequestAnswered(ReviewRequestAnswered $event): void
    {
        $review = $event->review;
        $context = $review->submission->context;
        $editors = ReviewEditors::of($review->submission, $review->stage_id);
        // Somebody has to know, even if nobody is assigned.
        $recipients = $editors->isNotEmpty() ? $editors->all() : array_filter([$context->contact_email]);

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
        $editors = ReviewEditors::of($event->review->submission, $event->review->stage_id)->reject(fn ($editor) => $editor->is($event->actor));

        $this->notifier->send(NotificationType::ReviewerComment, $event->review->submission->context, $editors, $event->review,
            mail: fn () => new ReviewCompleted($event->review));
    }
}
