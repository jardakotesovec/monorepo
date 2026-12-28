<?php

namespace App\Review;

use App\Enums\WorkflowStage;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** The editors who follow the reviews of a submission and hear from the reviewers. */
final readonly class ReviewEditors
{
    /** @return Collection<int, User> without those who are authors or reviewers of it themselves */
    public static function of(Submission $submission): Collection
    {
        return User::query()
            ->where('disabled', 0)
            ->whereIn('user_id', $submission->stageAssignments()->deciders(WorkflowStage::Review)->select('user_id'))
            ->get()
            ->filter(fn (User $user) => $user->accessTo($submission)->has(ReviewAction::Message->permission(), WorkflowStage::Review)
                && ! $user->accessTo($submission)->isReviewer())
            ->values();
    }
}
