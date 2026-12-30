<?php

namespace Pkp\Core\Auth;

use Illuminate\Session\DatabaseSessionHandler;

/**
 * Writes a session only if something in it has changed. Most requests change nothing.
 *
 * One that is in use does not expire because of this: StartSession notes in it from time to time that the cookie was sent.
 */
final class SessionHandler extends DatabaseSessionHandler
{
    /** The id and the content as they are in the database. */
    private ?string $stored = null;

    public function read($sessionId): string|false
    {
        $data = parent::read($sessionId);
        $this->stored = $sessionId.$data;

        return $data;
    }

    public function write($sessionId, $data): bool
    {
        if ($this->stored === $sessionId.$data) {
            return true;
        }

        $this->stored = $sessionId.$data;

        return parent::write($sessionId, $data);
    }
}
