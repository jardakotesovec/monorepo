<?php

namespace App\Policies;

use App\Access\JournalPermission as P;
use App\Models\Journal;
use App\Models\User;
use App\Models\UserGroup;

final class UserGroupPolicy
{
    /** Editors choose roles for the participants of a submission. */
    public function viewAny(User $user, Journal $journal): bool
    {
        $access = $user->accessIn($journal);

        return $access->has(P::UseEditorialTools) || $access->has(P::ManageUsers);
    }

    public function view(User $user, UserGroup $group): bool
    {
        return $this->viewAny($user, $group->journal);
    }

    public function create(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ManageUsers);
    }

    public function update(User $user, UserGroup $group): bool
    {
        // The group of the site administrators has no journal and is changed by nobody.
        return $group->context_id !== null && $user->accessIn($group->context_id)->has(P::ManageUsers);
    }

    public function delete(User $user, UserGroup $group): bool
    {
        return $this->update($user, $group);
    }
}
