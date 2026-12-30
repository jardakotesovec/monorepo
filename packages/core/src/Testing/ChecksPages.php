<?php

namespace Pkp\Core\Testing;

use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route as Router;
use Illuminate\Support\Str;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Auth\PasswordConfirmation;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;

/** Opens pages of a database that nobody knows, and finds those that fail. */
trait ChecksPages
{
    /**
     * Follows the links from the first page, as a search engine does.
     *
     * @param  int  $each  how many addresses of one route are enough
     * @return array<string, int> status by address
     */
    private function visitWebsite(int $each): array
    {
        Http::preventStrayRequests();
        $waiting = ['/', ...Context::query()->pluck('path')->map(fn (string $path) => "/$path")->all()];
        $visits = $statuses = [];

        while (($address = array_shift($waiting)) !== null) {
            $route = $this->routeOf($address);

            if (isset($statuses[$address]) || ($visits[$route] ?? 0) >= $each) {
                continue;
            }

            $visits[$route] = ($visits[$route] ?? 0) + 1;
            $response = $this->asGuest()->get($address);
            $statuses[$address] = $response->getStatusCode();
            $links = str_starts_with((string) $response->headers->get('Content-Type'), 'text/html') ? (string) $response->getContent() : '';
            preg_match_all('/(?:href|src)="([^"#]+)/', $links, $found);

            foreach ([...$found[1], ...array_filter([$response->headers->get('Location')])] as $link) {
                $link = Str::after(html_entity_decode($link), rtrim(config('app.url'), '/'));

                if (preg_match('#^/(?!/)#', $link) && ! Str::is(['*/login/signOut*', '/build/*', '/storage/*'], $link)) {
                    $waiting[] = $link;
                }
            }
        }

        return $statuses;
    }

    /** @return array<string, int> status by address, of what the API says to a manager and to an administrator */
    private function askApi(): array
    {
        Http::preventStrayRequests();
        $statuses = [];
        $prefix = 'api/v2/'.ApplicationDefinition::current()->context()->api.'/{context}/';
        $routes = collect(Router::getRoutes()->getRoutes())->filter(fn (Route $route) => in_array('GET', $route->methods(), true))->map->uri();

        foreach (Context::query()->get() as $context) {
            $this->asGuest()->actingAs($this->userWithRole(Role::Manager, $context), 'web');
            $submissions = fn (string $direction) => Submission::query()->where('context_id', $context->id)->orderBy('submission_id', $direction)->take(4)->get();
            // The first and the last ones are those that old/damage.php has changed.
            $firstAndLast = $submissions('asc')->concat($submissions('desc'));

            foreach ($routes->filter(fn (string $uri) => str_starts_with($uri, $prefix)) as $uri) {
                $of = str_contains($uri, '{submission}') ? $firstAndLast : [null];

                foreach ($of as $submission) {
                    $address = '/'.str_replace(['{context}', '{submission}', '{publication}'], [$context->path, (string) $submission?->id, (string) $submission?->current_publication_id], $uri);

                    if (! str_contains($address, '{')) {
                        $statuses[$address] = $this->getJson($address)->getStatusCode();
                    }
                }
            }
        }

        $this->asGuest()->actingAs($this->userWithRole(Role::SiteAdmin, null), 'web');
        app(PasswordConfirmation::class)->renew();

        foreach ($routes->filter(fn (string $uri) => str_starts_with($uri, 'api/v2/site/') && ! str_contains($uri, '{')) as $uri) {
            $statuses["/$uri"] = $this->getJson("/$uri")->getStatusCode();
        }

        return $statuses;
    }

    private function routeOf(string $address): string
    {
        // A route does not have the language of the page.
        $address = preg_replace('#^(/[^/]+)/[a-z]{2}(_[A-Za-z]+)?(?=/|$)#', '$1', $address);

        return collect(Router::getRoutes()->getRoutes())->first(fn (Route $route) => in_array('GET', $route->methods(), true)
            && $route->matches(request()->create($address)))?->uri() ?? $address;
    }
}
