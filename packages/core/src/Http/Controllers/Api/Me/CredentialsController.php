<?php

namespace Pkp\Core\Http\Controllers\Api\Me;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Pkp\Core\Actions\Accounts\ChangePassword;
use Pkp\Core\Actions\Invitations\SendInvitation;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\InvitationStatus;
use Pkp\Core\Enums\InvitationType;
use Pkp\Core\Http\Requests\Me\ChangeEmailRequest;
use Pkp\Core\Http\Requests\Me\ChangePasswordRequest;
use Pkp\Core\Models\Context;

/** What the user signs in with. */
final readonly class CredentialsController
{
    public function __construct(private Audit $audit) {}

    /** All other sessions of the user end. This one goes on, also with "keep me logged in". */
    public function changePassword(ChangePasswordRequest $request, Context $context, ChangePassword $changePassword): Response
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
    public function changeEmail(ChangeEmailRequest $request, Context $context, SendInvitation $send): JsonResponse
    {
        $send->handle(
            InvitationType::EmailChange,
            $context,
            $request->user(),
            $request->user(),
            ['newEmail' => $request->validated('email')],
        );
        $this->audit->record(AuditEvent::EmailChangeRequested);

        return response()->json(['data' => [/** @var string */ 'pendingEmail' => $request->validated('email')]], 202);
    }

    public function keepEmail(Request $request, Context $context): Response
    {
        $request->user()->invitations()->open()->where('type', InvitationType::EmailChange)
            ->update(['status' => InvitationStatus::Cancelled]);

        return response()->noContent();
    }
}
