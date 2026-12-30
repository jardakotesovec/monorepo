<?php

namespace Pkp\Core\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Pkp\Core\Models\User;

/**
 * Finds users by username or email address, whatever the case, and still knows
 * the password hashes of the first versions of OJS. Those are replaced by a
 * current one when the user signs in.
 */
final class UserProvider extends EloquentUserProvider
{
    public function retrieveByCredentials(array $credentials): ?User
    {
        $login = $credentials['login'] ?? $credentials['email'] ?? $credentials['username'] ?? null;

        if (! is_string($login) || $login === '') {
            return null;
        }

        return User::query()->whereLogin(str_contains($login, '@') ? 'email' : 'username', $login)->first();
    }

    /** An account that is disabled is signed out everywhere at once. */
    public function retrieveById($identifier): ?User
    {
        // Few requests need the settings. They are loaded when one is read.
        return User::query()->without('settingRows')->where('disabled', 0)->find($identifier);
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token): ?User
    {
        $user = $this->retrieveById($identifier);

        return $user?->remember_token && hash_equals($user->remember_token, $token) ? $user : null;
    }

    /** @param User $user */
    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        if (! is_string($password)) {
            return false;
        }

        $hash = $user->getAuthPassword();
        $oldAlgorithm = match (strlen($hash)) {
            32 => 'md5',
            40 => 'sha1',
            default => null,
        };

        return $oldAlgorithm !== null
            ? hash_equals($hash, hash($oldAlgorithm, $user->username.$password))
            : $this->hasher->check($password, $hash);
    }
}
