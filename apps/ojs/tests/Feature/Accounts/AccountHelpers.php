<?php

namespace Tests\Feature\Accounts;

use Closure;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Access\AccessResolver;

trait AccountHelpers
{
    private function countQueries(Closure $callback): int
    {
        // The first time the site is loaded as well.
        $callback();
        app(AccessResolver::class)->forget();

        return count($this->queriesOf($callback));
    }

    /**
     * Sends the form on the page that a link leads to.
     *
     * @param  array<string, mixed>  $input
     */
    private function submit(string $link, array $input = []): TestResponse
    {
        parse_str((string) parse_url($link, PHP_URL_QUERY), $query);

        return $this->post((string) parse_url($link, PHP_URL_PATH), [...$query, ...$input]);
    }

    private function signOut(): void
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();
    }
}
