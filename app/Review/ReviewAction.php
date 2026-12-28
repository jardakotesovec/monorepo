<?php

namespace App\Review;

use App\Access\SubmissionPermission;
use App\Enums\ReviewAssignmentStatus;
use App\Enums\ReviewConsideration;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Models\ReviewAssignment;
use App\Models\User;
use App\Orcid\OrcidSettings;
use Illuminate\Support\Str;

/**
 * What can be done with a review, and in which state of it.
 *
 * The one place for these rules: actions ask assertPossible(), and the API
 * tells its clients with availableTo() what they can offer.
 */
enum ReviewAction
{
    /** Dates, method, files, form. */
    case Edit;

    /** Take back a request without an answer. Nothing is left of it. */
    case Unassign;

    /** Do without a reviewer who has answered. The request stays in the list. */
    case Cancel;
    case Reinstate;

    /** Ask again after a refusal. */
    case Resend;
    case Remind;

    /** Accept or decline, by the reviewer or by an editor for them. */
    case Answer;

    /** Work on the review, by the reviewer. */
    case Write;

    /** Correct the review, or hand it in for the reviewer. */
    case EditReview;

    /** Note that an editor has opened the review. */
    case MarkAsViewed;

    /** The review is complete and counts. */
    case Confirm;
    case RevertConfirmation;
    case Thank;
    case Rate;
    case Export;

    /** Add it to the ORCID record of the reviewer, who has allowed that. */
    case SendToOrcid;

    /** Write to the reviewer. */
    case Message;

    public function isPossible(ReviewAssignment $review): bool
    {
        $isLive = ! $review->declined && ! $review->cancelled;
        $isAnswered = $review->date_confirmed !== null;
        $isSubmitted = $isLive && $review->date_completed !== null;
        $isInReview = $review->submission->isInReview();
        $isOpen = $isLive && ! $isSubmitted && $isInReview;

        return match ($this) {
            self::Edit => ! $review->cancelled,
            self::Unassign => $isLive && ! $isAnswered,
            self::Cancel => ! $review->cancelled && $isAnswered,
            self::Reinstate => $review->cancelled,
            self::Resend => $review->declined && ! $review->cancelled && $isInReview,
            self::Remind => $isOpen && in_array($review->status(), [ReviewAssignmentStatus::ResponseOverdue, ReviewAssignmentStatus::ReviewOverdue], true),
            self::Answer => $isOpen && ! $isAnswered,
            self::Write => $isOpen && $isAnswered,
            self::EditReview => $isSubmitted || $isOpen,
            self::MarkAsViewed => $isSubmitted && ($review->considered ?? ReviewConsideration::New) === ReviewConsideration::New && ! $review->isConfirmedByEditor(),
            self::Confirm => $isSubmitted && ! $review->isConfirmedByEditor(),
            self::RevertConfirmation => $isSubmitted && $review->isConfirmedByEditor(),
            self::Thank => $review->status() === ReviewAssignmentStatus::Complete,
            self::Rate, self::Export => $isSubmitted,
            self::SendToOrcid => $isSubmitted && $review->reviewer->hasOrcidAccess() && OrcidSettings::active($review->submission->journal)?->isMember() === true,
            self::Message => true,
        };
    }

    public function assertPossible(ReviewAssignment $review): void
    {
        if (! $this->isPossible($review)) {
            throw new StateConflict('review_state', __('submission.review.notPossible'));
        }
    }

    /** What an editor of the submission needs. */
    public function permission(): SubmissionPermission
    {
        return match ($this) {
            self::Answer, self::EditReview => SubmissionPermission::EditReviews,
            default => SubmissionPermission::ManageReviews,
        };
    }

    /**
     * What this editor can do with the review now.
     *
     * @return list<string> names in the API
     */
    public static function availableTo(User $editor, ReviewAssignment $review): array
    {
        $access = $editor->accessTo($review->submission);

        return array_values(array_map(
            fn (self $action) => Str::camel($action->name),
            array_filter(self::cases(), fn (self $action) => $action !== self::Write
                && $access->has($action->permission(), WorkflowStage::Review)
                && $action->isPossible($review)),
        ));
    }
}
