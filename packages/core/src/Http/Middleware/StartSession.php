<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Contracts\Session\Session;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession as BaseStartSession;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the cookie of the session only if it is news to the browser.
 *
 * Laravel sends it with every answer. The session gets a new id when somebody
 * signs in or begins to work as another user. An answer to an earlier request
 * that arrives after that would bring the old id back, and with it sign them out.
 * With "keep me logged in" it would even begin another session and end the new one.
 *
 * In place of the framework's class, see AuthServiceProvider.
 */
final class StartSession extends BaseStartSession
{
    /** Kept in the session: when the browser was last told how long the cookie lasts. */
    private const string SENT_AT = 'session_cookie_sent_at';

    /** On the request: it is time to tell it again. */
    private const string IS_DUE = 'session_cookie_is_due';

    /** On the request: the session was there when it began. */
    private const string EXISTED = 'session_existed';

    /** How long a request may be under way. After that the browser has not received the new cookie and needs another. */
    private const int LATE_SECONDS = 60;

    protected function handleStatefulRequest(Request $request, $session, Closure $next): Response
    {
        $known = $request->cookies->get($session->getName());
        $response = parent::handleStatefulRequest($request, $session, $next);

        if ($known === null) {
            return $response;
        }

        if ($known === $session->getId()) {
            return $request->attributes->get(self::IS_DUE) ? $response : $this->withoutCookie($response, $session);
        }

        if ($request->attributes->get(self::EXISTED)) {
            $this->cache(null)->put($this->replacedKey($known), true, self::LATE_SECONDS);
        } elseif ($this->cache(null)->has($this->replacedKey($known))) {
            // Signed in by "keep me logged in", only for this answer. The browser has the session that came in place of the known one.
            $session->getHandler()->destroy($session->getId());

            return $this->withoutCookie($response, $session);
        }

        return $response;
    }

    private function withoutCookie(Response $response, Session $session): Response
    {
        $config = $this->manager->getSessionConfig();
        $response->headers->removeCookie($session->getName(), $config['path'], $config['domain']);

        return $response;
    }

    /** The id itself is a secret. */
    private function replacedKey(string $id): string
    {
        return 'replaced-session:'.hash('sha256', $id);
    }

    /** Nobody is led back to an address of the API, and remembering it would write the session with every call. */
    protected function storeCurrentUrl(Request $request, $session)
    {
        if (! $request->is('api/*')) {
            parent::storeCurrentUrl($request, $session);
        }
    }

    protected function startSession(Request $request, $session)
    {
        $session = parent::startSession($request, $session);
        $sentAt = $session->get(self::SENT_AT);
        $isDue = $sentAt !== null && $sentAt < now()->getTimestamp() - $this->getSessionLifetimeInSeconds() / 10;
        $request->attributes->set(self::IS_DUE, $isDue);
        $request->attributes->set(self::EXISTED, $sentAt !== null);

        // Without it the session is new. If it has the id that the browser sent, that one is over, and nobody should be led back to it.
        if ($sentAt === null || $isDue) {
            $session->put(self::SENT_AT, now()->getTimestamp());
        }

        return $session;
    }
}
