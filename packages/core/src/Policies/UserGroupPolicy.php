<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\ContextPermission as P;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

final class UserGroupPolicy
{
    /** Editors choose roles for the participants of a submission. */
    public function viewAny(User $user, Context $context): bool
    {
        $access = $user->accessIn($context);

        return $access->has(P::UseEditorialTools) || $access->has(P::ManageUsers);
    }

    public function view(User $user, UserGroup $group): bool
    {
        return $this->viewAny($user, $group->context);
    }

    public function create(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ManageUsers);
    }

    public function update(User $user, UserGroup $group): bool
    {
        // The group of the site administrators has no context and is changed by nobody.
        return $group->context_id !== null && $user->accessIn($group->context_id)->has(P::ManageUsers);
    }

    public function delete(User $user, UserGroup $group): bool
    {
        return $this->update($user, $group);
    }
}
