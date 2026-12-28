<?php

namespace App\Policies;

use App\Models\ContributorRole;
use App\Models\Journal;
use App\Models\User;

/** The settings of the roles. Whoever enters contributors gets their names with the lists for that form. */
final class ContributorRolePolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->can('manageSettings', $journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $this->viewAny($user, $journal);
    }

    public function update(User $user, ContributorRole $role): bool
    {
        return $this->viewAny($user, $role->journal);
    }

    public function delete(User $user, ContributorRole $role): bool
    {
        return $this->update($user, $role);
    }
}
