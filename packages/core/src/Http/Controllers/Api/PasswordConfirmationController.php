<?php

namespace Pkp\Core\Http\Controllers\Api;

use Illuminate\Http\Response;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\PasswordConfirmation;
use Pkp\Core\Http\Requests\Me\ConfirmPasswordRequest;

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
