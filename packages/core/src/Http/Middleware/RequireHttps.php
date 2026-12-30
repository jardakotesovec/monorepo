<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Sends visitors from http to https, if FORCE_HTTPS says so. */
final class RequireHttps
{
    public function handle(Request $request, Closure $next): Response
    {
        // A proxy that is not in TRUSTED_PROXIES may say what it likes, but believing it here avoids an endless redirect.
        $isSecure = $request->isSecure() || $request->headers->get('X-Forwarded-Proto') === 'https';

        return ! config('pkp.force_https') || $isSecure || $request->is('up')
            ? $next($request)
            : redirect()->to('https://'.$request->getHost().$request->getRequestUri(), 301);
    }
}
