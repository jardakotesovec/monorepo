<?php

namespace App\Policies;

use App\Access\JournalPermission as P;
use App\Enums\InvitationType;
use App\Models\Invitation;
use App\Models\Journal;
use App\Models\User;
use Illuminate\Auth\Access\Response;

/** For the journal that invites. Whoever has the key of an invitation can answer it. */
final class InvitationPolicy
{
    public function viewAny(User $user, Journal $journal): bool
    {
        return $user->accessIn($journal)->has(P::ManageUsers);
    }

    /** The other types are between a person and the application, e.g. a new address that is not confirmed yet. */
    public function view(User $user, Invitation $invitation): Response
    {
        if ($invitation->type !== InvitationType::UserRoles || $invitation->context_id === null) {
            return Response::denyAsNotFound();
        }

        return $user->accessIn($invitation->context_id)->has(P::ManageUsers) ? Response::allow() : Response::deny();
    }

    public function create(User $user, Journal $journal): bool
    {
        return $this->viewAny($user, $journal);
    }

    public function cancel(User $user, Invitation $invitation): Response
    {
        return $this->view($user, $invitation);
    }
}
