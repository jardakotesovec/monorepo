<?php

namespace Pkp\Core\Enums;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;

/** The lists in which reviewers find their reviews. What an editor has cancelled is in none of them. */
enum OwnReviewView: string
{
    /** To be answered or written. */
    case ActionRequired = 'actionRequired';
    case All = 'all';
    case Completed = 'completed';
    case Declined = 'declined';
    case Published = 'published';

    /** Never written, and not wanted any more. */
    case Archived = 'archived';

    public function label(): string
    {
        return __('submission.dashboard.view.reviewAssignments.'.$this->value);
    }

    /** @param Builder<ReviewAssignment> $query */
    public function filter(Builder $query): void
    {
        match ($this) {
            self::ActionRequired => $query->active()->whereNull('date_completed')->whereHas('submission', $this->inReview(...)),
            self::All => $query->active()->where(fn (Builder $query) => $query
                ->whereHas('submission', $this->inReview(...))
                ->orWhere(fn (Builder $query) => $query->whereNotNull('date_completed')->whereHas('submission', $this->unpublished(...)))),
            self::Completed => $query->active()->whereNotNull('date_completed')->whereHas('submission', $this->unpublished(...)),
            self::Declined => $query->where('declined', 1)->where('cancelled', 0),
            self::Published => $query->active()->whereNotNull('date_completed')
                ->whereHas('submission', fn (Builder $submissions) => $submissions->where('status', SubmissionStatus::Published)),
            self::Archived => $query->active()->whereNull('date_completed')->whereDoesntHave('submission', $this->inReview(...)),
        };
    }

    /** @param Builder<Submission> $submissions */
    private function inReview(Builder $submissions): void
    {
        $submissions->inReview();
    }

    /** @param Builder<Submission> $submissions */
    private function unpublished(Builder $submissions): void
    {
        $submissions->whereNot('status', SubmissionStatus::Published);
    }
}
