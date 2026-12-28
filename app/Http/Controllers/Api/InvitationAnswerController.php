<?php

namespace App\Http\Controllers\Api;

use App\Actions\Invitations\AcceptInvitation;
use App\Actions\Invitations\CloseInvitation;
use App\Enums\InvitationStatus;
use App\Http\Requests\AnswerInvitationRequest;
use App\Http\Resources\OpenInvitationResource;
use App\Invitations\OpenInvitation;
use App\Models\Invitation;
use App\Models\Journal;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** For the person who was invited. Whoever has the key of the invitation can answer it. */
final class InvitationAnswerController
{
    public function show(Request $request, Journal $journal, int $invitation): OpenInvitationResource
    {
        return new OpenInvitationResource(
            OpenInvitation::find($journal, $invitation, (string) $request->header('Invitation-Key'), Auth::guard('web')->user()),
        );
    }

    /** Nobody is signed in by this. */
    public function accept(AnswerInvitationRequest $request, Journal $journal, int $invitation, AcceptInvitation $accept): Response
    {
        $accept->handle($request->invitation(), $request->account(), $request->boolean('emailConsent'));

        return response()->noContent();
    }

    /** With the key to accept, or with the one that can only decline. */
    public function decline(Request $request, Journal $journal, int $invitation, CloseInvitation $close): Response
    {
        $close->handle(
            Invitation::findToDecline($journal, $invitation, (string) $request->header('Invitation-Key')),
            InvitationStatus::Declined,
        );

        return response()->noContent();
    }
}
