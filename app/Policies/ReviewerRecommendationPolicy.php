<?php

namespace App\Policies;

use App\Models\Journal;
use App\Models\ReviewerRecommendation;
use App\Models\User;

/** What reviewers can advise is a setting of the journal. */
final class ReviewerRecommendationPolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('useEditorialTools', $journal);
    }

    public function view(User $user, ReviewerRecommendation $recommendation): bool
    {
        return $this->viewAny($user, $recommendation->journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function update(User $user, ReviewerRecommendation $recommendation): bool
    {
        return $this->create($user, $recommendation->journal);
    }

    public function delete(User $user, ReviewerRecommendation $recommendation): bool
    {
        return $this->create($user, $recommendation->journal);
    }
}
