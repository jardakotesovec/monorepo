<?php

namespace Pkp\Core\Auth;

use Illuminate\Contracts\Auth\Factory;
use Illuminate\Support\Facades\Password;
use Pkp\Core\Models\User;

/** Begins the session of a person who has shown who they are. */
final readonly class SignIn
{
    public function __construct(
        private Factory $auth,
        private Impersonation $impersonation,
        private PasswordConfirmation $confirmation,
        private Audit $audit,
    ) {}

    /** @param bool $withPassword or with something that is not proof enough for everything, such as a link in an email */
    public function handle(User $user, bool $withPassword, bool $remember = false): void
    {
        $this->impersonation->forget();
        $withPassword ? $this->confirmation->renew() : $this->confirmation->forget();

        // Gives the session a new id, so that one that was planted before is of no use.
        $this->auth->guard('web')->login($user, $remember);

        $user->forceFill(['date_last_login' => now()])->save();

        // Who remembers the password does not need the link any more.
        Password::deleteToken($user);

        $this->audit->record(AuditEvent::LoggedIn);
    }
}
