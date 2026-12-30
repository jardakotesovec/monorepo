<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\SubmissionPermission as S;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** Who may do something with a review. In which state it is possible is said by ReviewAction. */
final class ReviewAssignmentPolicy
{
    /** With the names of the reviewers. An application can have two review stages, and an editor work in one of them. */
    public function viewAny(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->hasInReview(S::ManageReviews);
    }

    /** The round of the request is checked as well. */
    public function create(User $user, Submission $submission): bool
    {
        return $this->viewAny($user, $submission);
    }

    /** Give somebody the role of a reviewer. */
    public function createReviewer(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->hasInReview(S::EditReviews);
    }

    /** What the authors get to read of the reviews. */
    public function viewReleased(User $user, Submission $submission): bool
    {
        return array_any(WorkflowStage::reviews(), $user->accessTo($submission)->isAuthor(...)) || $this->viewAny($user, $submission);
    }

    public function view(User $user, ReviewAssignment $review): bool
    {
        return $user->accessTo($review->submission)->has(S::ManageReviews, $review->stage_id);
    }

    public function update(User $user, ReviewAssignment $review): bool
    {
        return $user->accessTo($review->submission)->has(S::ManageReviews, $review->stage_id);
    }

    /** Speak for the reviewer: answer the request, change the text. */
    public function editReview(User $user, ReviewAssignment $review): bool
    {
        return $user->accessTo($review->submission)->has(S::EditReviews, $review->stage_id);
    }

    /** The reviews that one has to write oneself. */
    public function viewOwn(User $user, Context $context): bool
    {
        return $user->accessIn($context)->hasRole(Role::Reviewer);
    }
}
