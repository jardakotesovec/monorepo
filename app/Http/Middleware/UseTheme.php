<?php

namespace App\Http\Middleware;

use App\Website\Themes;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Takes the views of the page from the theme of the journal or the site. */
final readonly class UseTheme
{
    public function __construct(private Themes $themes) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->themes->apply();

        return $next($request);
    }
}
