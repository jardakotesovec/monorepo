<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Without a configuration there is nothing to show but the page that writes one. */
final class RequireInstallation
{
    public function handle(Request $request, Closure $next): Response
    {
        return filled(config('app.key')) || $request->is('index/install', 'up')
            ? $next($request)
            : redirect()->to(route('install'));
    }
}
