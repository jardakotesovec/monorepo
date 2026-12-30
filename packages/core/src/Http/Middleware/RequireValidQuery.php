<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Exceptions\MalformedUrlException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Refuses questions to the API that are not UTF-8, as no database can look for them. Laravel does the same for the path. */
final class RequireValidQuery
{
    public function handle(Request $request, Closure $next): Response
    {
        return mb_check_encoding($request->query->all(), 'UTF-8') ? $next($request) : throw new MalformedUrlException;
    }
}
