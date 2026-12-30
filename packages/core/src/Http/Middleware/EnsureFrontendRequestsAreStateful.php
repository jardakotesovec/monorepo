<?php

namespace Pkp\Core\Http\Middleware;

use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful as Middleware;

/**
 * Sanctum recognizes the interface by the Referer or Origin of a request. Some web servers and browsers leave them
 * out, and a link to a file that is pasted into the address bar has none. So the cookie of the session is enough.
 *
 * This opens nothing to other sites: browsers do not send the cookie with their requests (SameSite), except when
 * somebody follows a link, and whatever changes something has to pass PreventRequestForgery.
 *
 * In place of Sanctum's class, see AuthServiceProvider.
 */
final class EnsureFrontendRequestsAreStateful extends Middleware
{
    public static function fromFrontend($request): bool
    {
        return parent::fromFrontend($request) || ($request->bearerToken() === null && self::hasSessionCookie($request));
    }

    private static function hasSessionCookie($request): bool
    {
        return $request->cookies->has(config('session.cookie')) || $request->cookies->has(Auth::guard('web')->getRecallerName());
    }
}
