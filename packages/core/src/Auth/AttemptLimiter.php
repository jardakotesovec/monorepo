<?php

namespace Pkp\Core\Auth;

use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Pkp\Core\Models\Site;

/**
 * Slows down guessing: after some failed attempts from one address for one
 * account, further ones fail without being looked at. The site sets how many.
 * Another address is not affected, so nobody can lock out somebody else.
 *
 * Who is refused gets the answer of a failed attempt, so that a program does
 * not learn when to change its address.
 */
final readonly class AttemptLimiter
{
    public const string LOGIN = 'login';

    public const string PASSWORD_RESET = 'password_reset';

    /** Asking for the password of somebody who is signed in. */
    public const string CONFIRM = 'confirm';

    public function __construct(private RateLimiter $limiter, private Audit $audit) {}

    public function isExceeded(string $action, Request $request, string $account): bool
    {
        $site = Site::current();

        if (! $site->rate_limit_enabled || ! $this->limiter->tooManyAttempts($this->key($action, $request, $account), $site->rate_limit_max_attempts)) {
            return false;
        }

        $this->audit->record(AuditEvent::RateLimited, ['action' => $action]);

        return true;
    }

    public function count(string $action, Request $request, string $account): void
    {
        $this->limiter->hit($this->key($action, $request, $account), Site::current()->rate_limit_decay_seconds);
    }

    public function clear(string $action, Request $request, string $account): void
    {
        $this->limiter->clear($this->key($action, $request, $account));
    }

    /** Belongs to every refusal, whether the limit is reached or not. */
    public function advice(): string
    {
        $site = Site::current();

        return $site->rate_limit_enabled
            ? ' '.__('user.login.waitAfterFailures', ['minutes' => (int) ceil($site->rate_limit_decay_seconds / 60)])
            : '';
    }

    private function key(string $action, Request $request, string $account): string
    {
        return "$action:".hash('sha256', $this->network((string) $request->ip()).'|'.Str::lower(normalizer_normalize($account) ?: $account));
    }

    /** One customer usually has a whole /64 of IPv6 addresses. */
    private function network(string $ip): string
    {
        $bytes = inet_pton($ip);

        return $bytes !== false && strlen($bytes) === 16 ? bin2hex(substr($bytes, 0, 8)) : $ip;
    }
}
