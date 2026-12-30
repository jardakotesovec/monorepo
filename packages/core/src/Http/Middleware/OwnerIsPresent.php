<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Auth\Factory;
use Illuminate\Http\Request;
use Pkp\Core\Auth\Impersonation;
use Symfony\Component\HttpFoundation\Response;

/**
 * For what gives lasting access to an account: password, email address, API
 * tokens. Only its owner may do this, signed in with a browser. An API token or
 * somebody who works as this user may not.
 */
final readonly class OwnerIsPresent
{
    public function __construct(private Factory $auth, private Impersonation $impersonation) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->auth->guard('web')->check() || $this->impersonation->impersonatorId() !== null) {
            throw new AuthorizationException(__('account.ownerOnly'));
        }

        return $next($request);
    }
}
