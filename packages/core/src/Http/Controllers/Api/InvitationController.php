<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\JsonResponse;
use Pkp\Core\Actions\Invitations\CloseInvitation;
use Pkp\Core\Actions\Invitations\SendInvitation;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Http\Requests\InviteRequest;
use Pkp\Core\Http\Requests\ListRequest;
use Pkp\Core\Http\Resources\InvitationResource;
use Pkp\Core\Http\Resources\ResourceCollection;
use Pkp\Core\Invitations\OfferedRole;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Invitation;

/** Invitations to take roles in the context. */
final class InvitationController
{
    private const array RELATIONS = ['user.memberships.userGroup', 'inviter'];

    /** Those that wait for an answer, newest first. */
    public function index(ListRequest $request, Context $context): ResourceCollection
    {
        $page = $context->invitations()->open()->where('type', InvitationType::UserRoles)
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
    public function store(InviteRequest $request, Context $context, SendInvitation $send): JsonResponse
    {
        $link = $send->handle(
            InvitationType::UserRoles,
            $context,
            $request->recipient(),
            $request->user(),
            $request->payload(),
            message: $request->validated('message'),
        );

        return $this->describe($link->invitation)->response()->setStatusCode(201);
    }

    public function show(Context $context, Invitation $invitation): InvitationResource
    {
        return $this->describe($invitation);
    }

    public function cancel(Context $context, Invitation $invitation, CloseInvitation $close): InvitationResource
    {
        $close->handle($invitation, InvitationStatus::Cancelled);

        return $this->describe($invitation->refresh());
    }

    private function describe(Invitation $invitation): InvitationResource
    {
        return new InvitationResource($invitation->load(self::RELATIONS), OfferedRole::of($invitation));
    }
}
