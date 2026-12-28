<?php

namespace App\Policies;

use App\Access\SubmissionPermission as S;
use App\Enums\Role;
use App\Enums\WorkflowStage;
use App\Models\Journal;
use App\Models\ReviewAssignment;
use App\Models\Submission;
use App\Models\User;

/** Who may do something with a review. In which state it is possible is said by ReviewAction. */
final class ReviewAssignmentPolicy
{
    /** With the names of the reviewers. */
    public function viewAny(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::ManageReviews, WorkflowStage::Review);
    }

    public function create(User $user, Submission $submission): bool
    {
        return $this->viewAny($user, $submission);
    }

    /** Give somebody the role of a reviewer. */
    public function createReviewer(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::EditReviews, WorkflowStage::Review);
    }

    /** What the authors get to read of the reviews. */
    public function viewReleased(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->isAuthor(WorkflowStage::Review) || $this->viewAny($user, $submission);
    }

    public function view(User $user, ReviewAssignment $review): bool
    {
        return $this->viewAny($user, $review->submission);
    }

    public function update(User $user, ReviewAssignment $review): bool
    {
        return $this->viewAny($user, $review->submission);
    }

    /** Speak for the reviewer: answer the request, change the text. */
    public function editReview(User $user, ReviewAssignment $review): bool
    {
        return $user->accessTo($review->submission)->has(S::EditReviews, WorkflowStage::Review);
    }

    /** The reviews that one has to write oneself. */
    public function viewOwn(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->hasRole(Role::Reviewer);
    }
}
