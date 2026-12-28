<?php

namespace App\Policies;

use App\Access\SubmissionPermission as S;
use App\Enums\WorkflowStage;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\User;

/** Rounds are opened and closed by decisions. Reviewers know only their own reviews. */
final class ReviewRoundPolicy
{
    /** Authors see how far the review is, but nothing about the reviewers. */
    public function viewAny(User $user, Submission $submission): bool
    {
        $access = $user->accessTo($submission);

        return $access->has(S::ViewWorkflow, WorkflowStage::Review) || $access->isAuthor(WorkflowStage::Review);
    }

    public function view(User $user, ReviewRound $round): bool
    {
        return $this->viewAny($user, $round->submission);
    }

    public function manageReviews(User $user, ReviewRound $round): bool
    {
        return $user->accessTo($round->submission)->has(S::ManageReviews, WorkflowStage::Review);
    }

    /** What the authors answered, with their names. */
    public function viewAuthorResponse(User $user, ReviewRound $round): bool
    {
        return $this->view($user, $round) && $user->can('viewAuthors', $round->submission);
    }

    /** Answer the reviews as an author. */
    public function respond(User $user, ReviewRound $round): bool
    {
        return $user->accessTo($round->submission)->isAuthor(WorkflowStage::Review);
    }

    /** Ask the authors for an answer, correct and confirm it. */
    public function manageAuthorResponse(User $user, ReviewRound $round): bool
    {
        return $user->accessTo($round->submission)->has(S::EditReviews, WorkflowStage::Review);
    }
}
