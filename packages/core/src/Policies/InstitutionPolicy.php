<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\User;

/** Whoever sells subscriptions has to add the institution that wants one. */
final class InstitutionPolicy
{
    public function viewAny(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(ContextPermission::ManageInstitutions);
    }

    public function view(User $user, Institution $institution): bool
    {
        return $this->viewAny($user, $institution->context);
    }

    public function create(User $user, Context $context): bool
    {
        return $this->viewAny($user, $context);
    }

    public function update(User $user, Institution $institution): bool
    {
        return $this->viewAny($user, $institution->context);
    }

    public function delete(User $user, Institution $institution): bool
    {
        return $this->viewAny($user, $institution->context);
    }
}
