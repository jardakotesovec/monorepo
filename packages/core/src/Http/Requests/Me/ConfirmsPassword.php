<?php

namespace Pkp\Core\Http\Requests\Me;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Validator;
use Pkp\Core\Auth\AttemptLimiter;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;

/** Asks for the present password, because a session can be left open on a shared computer. */
trait ConfirmsPassword
{
    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty() && ! $this->knowsPassword()) {
                $validator->errors()->add('currentPassword', __('user.profile.form.oldPasswordInvalid').app(AttemptLimiter::class)->advice());
            }
        }];
    }

    private function knowsPassword(): bool
    {
        $limiter = app(AttemptLimiter::class);
        $user = $this->user();

        if ($limiter->isExceeded(AttemptLimiter::CONFIRM, $this, $user->username)) {
            return false;
        }

        if (Auth::guard('web')->getProvider()->validateCredentials($user, ['password' => $this->input('currentPassword')])) {
            $limiter->clear(AttemptLimiter::CONFIRM, $this, $user->username);

            return true;
        }

        $limiter->count(AttemptLimiter::CONFIRM, $this, $user->username);
        app(Audit::class)->record(AuditEvent::PasswordConfirmationFailed);

        return false;
    }
}
