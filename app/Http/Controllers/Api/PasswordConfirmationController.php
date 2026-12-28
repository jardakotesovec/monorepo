<?php

namespace App\Http\Controllers\Api;

use App\Auth\Audit;
use App\Auth\AuditEvent;
use App\Auth\PasswordConfirmation;
use App\Http\Requests\Me\ConfirmPasswordRequest;
use Illuminate\Http\Response;

/** Some actions need the password once more. */
final class PasswordConfirmationController
{
    /** Show the password once more, after a request was answered with 423. That request can then be sent again. */
    public function __invoke(ConfirmPasswordRequest $request, PasswordConfirmation $confirmation, Audit $audit): Response
    {
        $confirmation->renew();
        $audit->record(AuditEvent::PasswordConfirmed);

        return response()->noContent();
    }
}
