<?php

namespace App\Policies;

use App\Access\SubmissionPermission as S;
use App\Enums\WorkflowStage;
use App\Models\ReviewerSuggestion;
use App\Models\Submission;
use App\Models\User;

/** The authors propose reviewers while they write the submission. Afterwards the list is for the editors. */
final class ReviewerSuggestionPolicy
{
    public function viewAny(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(S::ViewWorkflow) || $user->accessTo($submission)->isAuthor(WorkflowStage::Submission);
    }

    public function create(User $user, Submission $submission): bool
    {
        $access = $user->accessTo($submission);

        return $access->isAuthor(WorkflowStage::Submission) || $access->has(S::EditMetadata, WorkflowStage::Submission);
    }

    public function update(User $user, ReviewerSuggestion $suggestion): bool
    {
        return $this->create($user, $suggestion->submission);
    }

    public function delete(User $user, ReviewerSuggestion $suggestion): bool
    {
        return $this->create($user, $suggestion->submission);
    }

    /** Whether the person has an account, and what came of the suggestion. */
    public function viewOutcome(User $user, ReviewerSuggestion $suggestion): bool
    {
        return $user->accessTo($suggestion->submission)->has(S::ManageReviews);
    }
}
