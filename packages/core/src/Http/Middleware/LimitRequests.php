<?php

namespace Pkp\Core\Http\Middleware;

use Illuminate\Routing\Middleware\ThrottleRequests;

/** "throttle:20,5" counts each route for itself. Laravel's own adds up all routes, so a few searches would use up the attempts to sign up. */
final class LimitRequests extends ThrottleRequests
{
    protected function resolveRequestSignature($request)
    {
        return sha1($request->method().$request->route()->uri().parent::resolveRequestSignature($request));
    }
}
