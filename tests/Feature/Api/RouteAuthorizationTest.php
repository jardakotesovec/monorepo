<?php

namespace Tests\Feature\Api;

use Illuminate\Auth\Middleware\Authorize;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/** No API route may forget to say who can use it. */
final class RouteAuthorizationTest extends TestCase
{
    #[Test]
    public function every_api_route_declares_its_authorization(): void
    {
        $silent = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v2'))
            ->reject(fn (Route $route) => collect($route->gatherMiddleware())->contains(
                fn ($middleware) => is_string($middleware) && ($middleware === 'public' || $middleware === 'own'
                    || str_starts_with($middleware, 'can:') || str_starts_with($middleware, Authorize::class)),
            ))
            ->map(fn (Route $route) => implode('|', $route->methods()).' '.$route->uri());

        $this->assertSame([], $silent->values()->all());
    }

    #[Test]
    public function every_api_route_asks_who_is_there_unless_it_is_public(): void
    {
        $open = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v2'))
            ->reject(fn (Route $route) => array_intersect(['public', 'auth:sanctum,legacy-token'], $route->gatherMiddleware()) !== [])
            ->map(fn (Route $route) => $route->uri());

        $this->assertSame([], $open->values()->all());
    }
}
