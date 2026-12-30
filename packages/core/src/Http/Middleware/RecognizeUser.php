<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** For addresses that are open to everybody but say more to somebody who is signed in. */
final class RecognizeUser
{
    private const array GUARDS = ['sanctum', 'legacy-token'];

    public function handle(Request $request, Closure $next): Response
    {
        if ($guard = array_find(self::GUARDS, fn (string $guard) => Auth::guard($guard)->check())) {
            Auth::shouldUse($guard);
        }

        return $next($request);
    }
}
