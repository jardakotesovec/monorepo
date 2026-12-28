<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Accounts\ChangePassword;
use App\Actions\Invitations\SendInvitation;
use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Enums\InvitationStatus;
use App\Enums\InvitationType;
use App\Http\Requests\Me\ChangeEmailRequest;
use App\Http\Requests\Me\ChangePasswordRequest;
use App\Models\Journal;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/** What the user signs in with. */
final readonly class CredentialsController
{
    public function __construct(private Audit $audit) {}

    /** All other sessions of the user end. This one goes on, also with "keep me logged in". */
    public function changePassword(ChangePasswordRequest $request, Journal $journal, ChangePassword $changePassword): Response
    {
        $changePassword->handle($request->user(), $request->validated('password'));
        $guard = Auth::guard('web');
        // Signing in would give the session another one, which the open pages do not know.
        $token = $request->session()->token();
        $guard->login($request->user(), remember: $request->cookies->has($guard->getRecallerName()));
        $request->session()->put('_token', $token);
        $this->audit->record(AuditEvent::PasswordChanged);

        return response()->noContent();
    }

    /** Sends a link to the new address. Nothing changes until it is opened. */
    public function changeEmail(ChangeEmailRequest $request, Journal $journal, SendInvitation $send): JsonResponse
    {
        $send->handle(
            InvitationType::EmailChange,
            $journal,
            $request->user(),
            $request->user(),
            ['newEmail' => $request->validated('email')],
        );
        $this->audit->record(AuditEvent::EmailChangeRequested);

        return response()->json(['data' => [/** @var string */ 'pendingEmail' => $request->validated('email')]], 202);
    }

    public function keepEmail(Request $request, Journal $journal): Response
    {
        $request->user()->invitations()->open()->where('type', InvitationType::EmailChange)
            ->update(['status' => InvitationStatus::Cancelled]);

        return response()->noContent();
    }
}
