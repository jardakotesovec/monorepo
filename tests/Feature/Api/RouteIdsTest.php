<?php

namespace Tests\Feature\Api;

use App\Enums\Role;
use App\Models\Journal;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** Something else in the place of an id is not found. The database is not asked, as it would fail. */
final class RouteIdsTest extends TestCase
{
    use RefreshDatabase;

    /** Not ids: names, keys and languages. */
    private const array NAMES = ['journal', 'group', 'key', 'locale', 'identifier'];

    public function test_nonsense_in_the_place_of_an_id_is_not_found(): void
    {
        $this->createSite();
        $this->actingAs($this->userWithRole(Role::Manager, Journal::factory()->create(['path' => 'physics'])), 'web');

        $routes = collect(Router::getRoutes()->getRoutes())
            ->filter(fn (Route $route) => str_starts_with($route->uri(), 'api/v2/') && array_diff($route->parameterNames(), self::NAMES) !== []);
        $this->assertNotEmpty($routes);

        foreach ($routes as $route) {
            foreach (['abc', '1.5', '-1', '3000000000', '99999999999999999999'] as $id) {
                $path = preg_replace('/\{\w+}/', $id, str_replace('{journal}', 'physics', $route->uri()));
                $this->assertContains($this->json($route->methods()[0], "/$path")->status(), [404, 405], "{$route->methods()[0]} $path");
            }
        }
    }
}
