<?php

namespace Pkp\Core\Policies;

use Illuminate\Auth\Access\Response;
use Illuminate\Support\Collection;
use Pkp\Core\Access\ContextPermission as P;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;
use Pkp\Core\Support\CurrentContext;

/**
 * What may be done with an account from within a context.
 *
 * An account belongs to a person, not to a context. Only site administrators
 * add accounts and change what is in them. A manager of a context may disable or
 * merge one only if the person works for no context of somebody else. The roles
 * in a context are the business of its managers alone.
 *
 * Load `memberships.userGroup` before a list of users is checked one by one.
 */
final readonly class UserPolicy
{
    public function __construct(private CurrentContext $context) {}

    public function viewAny(User $actor, Context $context): bool
    {
        return $actor->accessIn($context)->has(P::ViewUsers);
    }

    /** Name, roles and what is public. */
    public function view(User $actor, User $user): bool
    {
        return $actor->accessIn($this->context->get())->has(P::ViewUsers);
    }

    /** Address, dates and everything else. */
    public function viewDetails(User $actor, User $user): bool
    {
        return $this->managesUsersHere($actor);
    }

    /** Managers invite people, who then make their account themselves. */
    public function create(User $actor, Context $context): bool
    {
        return $actor->isSiteAdmin();
    }

    /** The data of the account. The own one is changed under "me", where the present password is asked for. */
    public function update(User $actor, User $user): bool
    {
        return $actor->isSiteAdmin() && $this->changeStatus($actor, $user);
    }

    public function changeStatus(User $actor, User $user): bool
    {
        return ! $actor->is($user) && $this->managesUsersHere($actor) && $this->answersForAccount($actor, $user);
    }

    /** The account goes. For the one that stays see receiveMerge(). */
    public function merge(User $actor, User $user): bool
    {
        return $this->changeStatus($actor, $user);
    }

    public function receiveMerge(User $actor, User $user): bool
    {
        return $this->managesUsersHere($actor) && ($actor->is($user) || $this->answersForAccount($actor, $user));
    }

    /** Give and end roles in this context. */
    public function manageRoles(User $actor, User $user): bool
    {
        return $this->managesUsersHere($actor) && ($actor->is($user) || ! $this->isSiteAdmin($user));
    }

    /**
     * Never somebody who may do more than the actor.
     *
     * An author or an editor would show an anonymous reviewer who wrote the submission. To refuse only these would
     * tell it as well, so it is nobody.
     */
    public function impersonate(User $actor, User $user): Response
    {
        $isPossible = ! $actor->is($user)
            && ! $user->disabled
            && $actor->accessIn($this->context->get())->has(P::Impersonate)
            && ! $this->isSiteAdmin($user)
            && ($actor->isSiteAdmin() || $this->presentRoles($user)->every(
                fn (UserGroupMembership $role) => $actor->accessIn($role->userGroup->context_id)
                    ->has($role->userGroup->permit_settings ? P::ManageSettings : P::Impersonate),
            ));

        return match (true) {
            ! $isPossible => Response::deny(__('grid.user.cannotAdminister')),
            $actor->reviewsAnonymously() => Response::deny(__('user.logInAs.reviewsAnonymously')),
            default => Response::allow(),
        };
    }

    /** What editors note about a reviewer. The person never sees it. */
    public function viewEditorialNotes(User $actor, User $user): bool
    {
        return ! $actor->is($user)
            && $this->view($actor, $user)
            && $user->loadMissing('memberships.userGroup')->memberships->contains(
                fn (UserGroupMembership $role) => $role->userGroup->role_id === Role::Reviewer
                    && $role->userGroup->context_id === $this->context->id(),
            );
    }

    private function managesUsersHere(User $actor): bool
    {
        return $actor->accessIn($this->context->get())->has(P::ManageUsers);
    }

    /** Does the actor manage the users of every context the person works for? Nobody does for a site administrator. */
    private function answersForAccount(User $actor, User $user): bool
    {
        return ! $this->isSiteAdmin($user)
            && ($actor->isSiteAdmin() || $this->presentRoles($user)->every(
                fn (UserGroupMembership $role) => $actor->accessIn($role->userGroup->context_id)->has(P::ManageUsers),
            ));
    }

    private function isSiteAdmin(User $user): bool
    {
        return $this->presentRoles($user)->contains(fn (UserGroupMembership $role) => $role->userGroup->role_id === Role::SiteAdmin);
    }

    /** @return Collection<int, UserGroupMembership> including those that have not begun yet */
    private function presentRoles(User $user): Collection
    {
        return $user->loadMissing('memberships.userGroup')->memberships
            ->reject(fn (UserGroupMembership $role) => $role->hasEnded());
    }
}
