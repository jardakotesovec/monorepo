<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\User;

/** The settings of the roles. Whoever enters contributors gets their names with the lists for that form. */
final class ContributorRolePolicy
{
    public function viewAny(User $user, Context $context): bool
    {
        return $user->can('manageSettings', $context);
    }

    public function create(User $user, Context $context): bool
    {
        return $this->viewAny($user, $context);
    }

    public function update(User $user, ContributorRole $role): bool
    {
        return $this->viewAny($user, $role->context);
    }

    public function delete(User $user, ContributorRole $role): bool
    {
        return $this->update($user, $role);
    }
}
