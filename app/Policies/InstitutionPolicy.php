<?php

namespace App\Policies;

use App\Access\JournalPermission;
use App\Models\Institution;
use App\Models\Journal;
use App\Models\User;

/** Whoever sells subscriptions has to add the institution that wants one. */
final class InstitutionPolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(JournalPermission::ManageInstitutions);
    }

    public function view(User $user, Institution $institution): bool
    {
        return $this->viewAny($user, $institution->journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $this->viewAny($user, $journal);
    }

    public function update(User $user, Institution $institution): bool
    {
        return $this->viewAny($user, $institution->journal);
    }

    public function delete(User $user, Institution $institution): bool
    {
        return $this->viewAny($user, $institution->journal);
    }
}
