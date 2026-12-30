<?php

namespace Pkp\Core\Auth;

use Illuminate\Contracts\Session\Session;

/**
 * Remembers that the person in front of the browser has shown the password. A
 * session alone does not say so: it can be left open, or begin with a link.
 * It holds as long as AUTH_PASSWORD_TIMEOUT says, 0 turns it off.
 */
final readonly class PasswordConfirmation
{
    private const string SESSION_KEY = 'auth.password_confirmed_at';

    public function __construct(private Session $session) {}

    public function isValid(): bool
    {
        $timeout = (int) config('auth.password_timeout');

        return $timeout <= 0 || now()->getTimestamp() - $this->session->get(self::SESSION_KEY, 0) <= $timeout;
    }

    /** The password was right, or the confirmation is in use and holds for longer. */
    public function renew(): void
    {
        $this->session->put(self::SESSION_KEY, now()->getTimestamp());
    }

    /** Somebody else has the session now. */
    public function forget(): void
    {
        $this->session->forget(self::SESSION_KEY);
    }
}
