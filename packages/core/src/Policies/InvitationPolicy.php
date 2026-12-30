<?php

namespace Pkp\Core\Policies;

use Illuminate\Auth\Access\Response;
use Pkp\Core\Access\ContextPermission as P;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Invitation;
use Pkp\Core\Models\User;

/** For the context that invites. Whoever has the key of an invitation can answer it. */
final class InvitationPolicy
{
    public function viewAny(User $user, Context $context): bool
    {
        return $user->accessIn($context)->has(P::ManageUsers);
    }

    /** The other types are between a person and the application, e.g. a new address that is not confirmed yet. */
    public function view(User $user, Invitation $invitation): Response
    {
        if ($invitation->type !== InvitationType::UserRoles || $invitation->context_id === null) {
            return Response::denyAsNotFound();
        }

        return $user->accessIn($invitation->context_id)->has(P::ManageUsers) ? Response::allow() : Response::deny();
    }

    public function create(User $user, Context $context): bool
    {
        return $this->viewAny($user, $context);
    }

    public function cancel(User $user, Invitation $invitation): Response
    {
        return $this->view($user, $invitation);
    }
}
