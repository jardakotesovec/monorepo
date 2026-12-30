<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\ReviewerRecommendation;
use Pkp\Core\Models\User;

/** What reviewers can advise is a setting of the context. */
final class ReviewerRecommendationPolicy
{
    public function viewAny(User $user, Context $context): bool
    {
        return $user->can('useEditorialTools', $context);
    }

    public function view(User $user, ReviewerRecommendation $recommendation): bool
    {
        return $this->viewAny($user, $recommendation->context);
    }

    public function create(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function update(User $user, ReviewerRecommendation $recommendation): bool
    {
        return $this->create($user, $recommendation->context);
    }

    public function delete(User $user, ReviewerRecommendation $recommendation): bool
    {
        return $this->create($user, $recommendation->context);
    }
}
