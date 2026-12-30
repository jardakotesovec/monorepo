<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Pkp\Core\Models\User;
use SensitiveParameter;

/**
 * Sets a new password. The user's other sessions end with it, see the
 * middleware AuthenticateSession, and so does "keep me logged in".
 */
final readonly class ChangePassword
{
    /** @param bool $isTemporary the user has to choose another one at the next sign-in */
    public function handle(User $user, #[SensitiveParameter] string $password, bool $isTemporary = false): void
    {
        $user->forceFill([
            'password' => $password,
            'must_change_password' => $isTemporary,
            'remember_token' => Str::random(60),
        ])->save();

        Password::deleteToken($user);
    }
}
