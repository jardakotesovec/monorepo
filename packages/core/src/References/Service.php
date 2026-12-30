<?php

namespace Pkp\Core\References;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Sleep;

/** Asks a service that knows about publications, and not faster than it allows. */
final readonly class Service
{
    /**
     * @param  string  $name  those with the same name share the limit
     * @param  array<string, string>  $query
     * @return array<string, mixed>|null null if it knows nothing about it
     *
     * @throws ConnectionException|RequestException if it does not answer or refuses to
     */
    public static function get(string $name, int $perSecond, string $url, array $query = [], ?string $token = null): ?array
    {
        while (! RateLimiter::attempt("references:$name", $perSecond, fn () => true, 1)) {
            Sleep::for(200)->milliseconds();
        }

        $response = Http::acceptJson()->timeout(20)->connectTimeout(10)
            ->when($token !== null, fn ($request) => $request->withToken($token))
            ->get($url, $query);

        if ($response->notFound()) {
            return null;
        }

        $answer = $response->throw()->json();

        return is_array($answer) ? $answer : null;
    }
}
