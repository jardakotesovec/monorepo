<?php

namespace Pkp\Core\Review;

use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** The editors who follow the reviews of a submission and hear from the reviewers. */
final readonly class ReviewEditors
{
    /** @return Collection<int, User> without those who are authors or reviewers of it themselves */
    public static function of(Submission $submission, WorkflowStage $stage): Collection
    {
        return User::query()
            ->where('disabled', 0)
            ->whereIn('user_id', $submission->stageAssignments()->deciders($stage)->select('user_id'))
            ->get()
            ->filter(fn (User $user) => $user->accessTo($submission)->has(ReviewAction::Message->permission(), $stage)
                && ! $user->accessTo($submission)->isReviewer())
            ->values();
    }
}
