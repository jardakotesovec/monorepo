<?php

namespace Pkp\Core\Actions\Review;

use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Events\ReviewAssignmentChanged;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Mail\Reviews\ReviewChanged;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Review\ReviewAction;

/** Changes the conditions of a review. The reviewer hears of other dates and another method, not of the rest. */
final readonly class UpdateReviewAssignment
{
    public function __construct(private ChangeReview $change, private Notifier $notifier) {}

    /**
     * @param  array<string, mixed>  $changes  by attribute name
     * @param  list<int>|null  $fileIds  files that the reviewer gets, as they are if null
     */
    public function handle(ReviewAssignment $review, array $changes, ?array $fileIds, ?User $actor): void
    {
        $this->change->handle($review, ReviewAction::Edit, function () use ($review, $changes, $fileIds, $actor) {
            $review->fill($changes);

            // The answers belong to the questions of the form.
            if ($review->isDirty('review_form_id')) {
                if ($review->date_completed !== null) {
                    throw new StateConflict('review_submitted', __('submission.review.formIsAnswered'));
                }

                $review->formResponses()->delete();
            }

            // Both sides wrote what they wrote because the other one would not know them.
            if ($review->date_completed !== null && $review->isDirty('review_method')) {
                $before = $review->getOriginal('review_method');

                if (($before->hidesReviewer() && ! $review->review_method->hidesReviewer()) || ($before->hidesAuthor() && ! $review->review_method->hidesAuthor())) {
                    throw new StateConflict('review_submitted', __('submission.review.anonymityIsPromised'));
                }
            }

            $concernsReviewer = ! $review->declined && $review->isDirty(['date_due', 'date_response_due', 'review_method']);
            $review->save();

            if ($fileIds !== null) {
                $review->files()->sync($fileIds);
            }

            if ($concernsReviewer) {
                $this->notifier->send(NotificationType::ReviewAssignmentUpdated, $review->submission->context, [$review->reviewer], $review,
                    mail: fn () => new ReviewChanged($review)->sentBy($actor));
            }

            ReviewAssignmentChanged::dispatch($review, $actor);
        });
    }
}
