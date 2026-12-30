<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\SubmissionPermission as S;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\ReviewRound;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** Rounds are opened and closed by decisions. Reviewers know only their own reviews. */
final class ReviewRoundPolicy
{
    /** Authors see how far the review is, but nothing about the reviewers. */
    public function viewAny(User $user, Submission $submission): bool
    {
        return array_any(WorkflowStage::reviews(), fn (WorkflowStage $stage) => $this->viewStage($user, $submission, $stage));
    }

    public function view(User $user, ReviewRound $round): bool
    {
        return $this->viewStage($user, $round->submission, $round->stage_id);
    }

    public function manageReviews(User $user, ReviewRound $round): bool
    {
        return $user->accessTo($round->submission)->has(S::ManageReviews, $round->stage_id);
    }

    /** What the authors answered, with their names. */
    public function viewAuthorResponse(User $user, ReviewRound $round): bool
    {
        return $this->view($user, $round) && $user->can('viewAuthors', $round->submission);
    }

    /** Answer the reviews as an author. */
    public function respond(User $user, ReviewRound $round): bool
    {
        return $user->accessTo($round->submission)->isAuthor($round->stage_id);
    }

    /** Ask the authors for an answer, correct and confirm it. */
    public function manageAuthorResponse(User $user, ReviewRound $round): bool
    {
        return $user->accessTo($round->submission)->has(S::EditReviews, $round->stage_id);
    }

    private function viewStage(User $user, Submission $submission, WorkflowStage $stage): bool
    {
        $access = $user->accessTo($submission);

        return $access->has(S::ViewWorkflow, $stage) || $access->isAuthor($stage);
    }
}
