<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Website\Themes;
use Symfony\Component\HttpFoundation\Response;

/** Takes the views of the page from the theme of the context or the site. */
final readonly class UseTheme
{
    public function __construct(private Themes $themes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->themes->apply();

        return $next($request);
    }
}
