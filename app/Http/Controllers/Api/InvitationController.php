<?php

namespace App\Http\Controllers\Api;

use App\Actions\Invitations\CloseInvitation;
use App\Actions\Invitations\SendInvitation;
use App\Enums\InvitationStatus;
use App\Enums\InvitationType;
use App\Http\Requests\InviteRequest;
use App\Http\Requests\ListRequest;
use App\Http\Resources\InvitationResource;
use App\Http\Resources\ResourceCollection;
use App\Invitations\OfferedRole;
use App\Models\Invitation;
use App\Models\Journal;
use Illuminate\Http\JsonResponse;

/** Invitations to take roles in the journal. */
final class InvitationController
{
    private const array RELATIONS = ['user.memberships.userGroup', 'inviter'];

    /** Those that wait for an answer, newest first. */
    public function index(ListRequest $request, Journal $journal): ResourceCollection
    {
        $page = $journal->invitations()->open()->where('type', InvitationType::UserRoles)
            ->with(self::RELATIONS)
            ->orderByDesc('invitation_id')
            ->paginate($request->perPage());
        $roles = OfferedRole::ofAll($page->items());

        return new ResourceCollection(
            $page->through(fn (Invitation $invitation) => new InvitationResource($invitation, $roles[$invitation->id])),
            InvitationResource::class,
        );
    }

    /** Takes the place of an earlier one to the same person that was not answered. */
    public function store(InviteRequest $request, Journal $journal, SendInvitation $send): JsonResponse
    {
        $link = $send->handle(
            InvitationType::UserRoles,
            $journal,
            $request->recipient(),
            $request->user(),
            $request->payload(),
            message: $request->validated('message'),
        );

        return $this->describe($link->invitation)->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Invitation $invitation): InvitationResource
    {
        return $this->describe($invitation);
    }

    public function cancel(Journal $journal, Invitation $invitation, CloseInvitation $close): InvitationResource
    {
        $close->handle($invitation, InvitationStatus::Cancelled);

        return $this->describe($invitation->refresh());
    }

    private function describe(Invitation $invitation): InvitationResource
    {
        return new InvitationResource($invitation->load(self::RELATIONS), OfferedRole::of($invitation));
    }
}
