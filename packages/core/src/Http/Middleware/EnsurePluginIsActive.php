<?php

namespace Pkp\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pkp\Core\Plugins\PluginManager;
use Symfony\Component\HttpFoundation\Response;

/** The routes of a plugin do not exist where the plugin is switched off. */
final readonly class EnsurePluginIsActive
{
    public function __construct(private PluginManager $plugins) {}

    public function handle(Request $request, Closure $next, string $plugin): Response
    {
        abort_unless($this->plugins->isActive($plugin), 404);

        return $next($request);
    }
}
