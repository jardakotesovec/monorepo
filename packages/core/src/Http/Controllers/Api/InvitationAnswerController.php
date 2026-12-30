<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Pkp\Core\Actions\Invitations\AcceptInvitation;
use Pkp\Core\Actions\Invitations\CloseInvitation;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Http\Requests\AnswerInvitationRequest;
use Pkp\Core\Http\Resources\OpenInvitationResource;
use Pkp\Core\Invitations\OpenInvitation;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Invitation;

/** For the person who was invited. Whoever has the key of the invitation can answer it. */
final class InvitationAnswerController
{
    public function show(Request $request, Context $context, int $invitation): OpenInvitationResource
    {
        return new OpenInvitationResource(
            OpenInvitation::find($context, $invitation, (string) $request->header('Invitation-Key'), Auth::guard('web')->user()),
        );
    }

    /** Nobody is signed in by this. */
    public function accept(AnswerInvitationRequest $request, Context $context, int $invitation, AcceptInvitation $accept): Response
    {
        $accept->handle($request->invitation(), $request->account(), $request->boolean('emailConsent'));

        return response()->noContent();
    }

    /** With the key to accept, or with the one that can only decline. */
    public function decline(Request $request, Context $context, int $invitation, CloseInvitation $close): Response
    {
        $close->handle(
            Invitation::findToDecline($context, $invitation, (string) $request->header('Invitation-Key')),
            InvitationStatus::Declined,
        );

        return response()->noContent();
    }
}
