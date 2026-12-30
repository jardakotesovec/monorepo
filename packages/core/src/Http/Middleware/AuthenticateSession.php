<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\Request;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Auth\Impersonation;
use Pkp\Core\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Ends a session when the password was changed elsewhere, or when it goes on
 * from another IP address. The request goes on as that of a visitor.
 *
 * It is the password of the person who is really there that counts, not that of
 * the user they work as. Takes the place of the classes of Laravel and Sanctum
 * with the same name.
 */
final readonly class AuthenticateSession
{
    private const string PASSWORD = 'session_password';

    private const string IP = 'session_ip';

    public function __construct(private Factory $auth, private Impersonation $impersonation, private Audit $audit) {}

    public function handle(Request $request, Closure $next): Response
    {
        $guard = $this->auth->guard('web');

        if (! $request->hasSession() || ! $guard->check()) {
            return $this->remember($request, $next($request));
        }

        if ($reason = $this->reasonToEnd($request)) {
            $this->audit->record(AuditEvent::SessionEnded, ['reason' => $reason]);
            $guard->logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $next($request);
        }

        return $this->remember($request, $next($request));
    }

    private function reasonToEnd(Request $request): ?string
    {
        $session = $request->session();
        $person = $this->person();

        return match (true) {
            $person === null => 'account_disabled',
            $session->has(self::PASSWORD) && ! hash_equals($session->get(self::PASSWORD), $this->fingerprint($person)) => 'password_changed',
            config('pkp.session_check_ip') && $session->has(self::IP) && $session->get(self::IP) !== $request->ip() => 'ip_changed',
            default => null,
        };
    }

    /** After the request, as it may have signed somebody in or changed the password of this session. */
    private function remember(Request $request, Response $response): Response
    {
        if ($request->hasSession() && $this->auth->guard('web')->hasUser() && $person = $this->person()) {
            $request->session()->put([self::PASSWORD => $this->fingerprint($person), self::IP => $request->ip()]);
        }

        return $response;
    }

    private function person(): ?User
    {
        if ($this->impersonation->impersonatorId() === null) {
            return $this->auth->guard('web')->user();
        }

        $impersonator = $this->impersonation->impersonator();

        return $impersonator?->disabled ? null : $impersonator;
    }

    private function fingerprint(User $user): string
    {
        return hash_hmac('sha256', $user->password, config('app.key'));
    }
}
