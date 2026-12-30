<?php

namespace Doaj;

use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Support\Html;

/** The API of DOAJ with the key of one journal. https://doaj.org/api/v4/docs */
final readonly class DoajClient
{
    private const string ADDRESS = 'https://doaj.org/api/articles';

    private function __construct(private string $key) {}

    public static function of(Journal $journal): self
    {
        return new self((string) self::key($journal));
    }

    /** Whether the journal wants to be in contact with DOAJ. */
    public static function canAsk(Journal $journal): bool
    {
        return filled(self::key($journal)) && ! config('pkp.sandbox');
    }

    /**
     * Makes a record, or changes that with the same DOI and address.
     *
     * @param  array<string, mixed>  $article
     * @return string its id
     *
     * @throws DoajRefused|DoajUnavailable
     */
    public function save(array $article): string
    {
        $response = $this->ask(fn (PendingRequest $http) => $http->post(self::ADDRESS, $article));
        $id = $response->json('id');

        return is_string($id) && $id !== '' ? $id : throw new DoajUnavailable('DOAJ did not say which id the article has.');
    }

    /** @throws DoajRefused|DoajUnavailable */
    public function delete(string $id): void
    {
        $this->ask(fn (PendingRequest $http) => $http->delete(self::ADDRESS.'/'.rawurlencode($id)), mayBeGone: true);
    }

    /**
     * The key is in the address, so no exception that tells the address may get into a log.
     *
     * @param  Closure(PendingRequest): Response  $request
     */
    private function ask(Closure $request, bool $mayBeGone = false): Response
    {
        try {
            $response = $request(Http::withQueryParameters(['api_key' => $this->key])->acceptJson()->connectTimeout(5)->timeout(30));
        } catch (ConnectionException) {
            throw new DoajUnavailable('There is no connection to DOAJ.');
        }

        return match (true) {
            $response->successful(), $mayBeGone && $response->notFound() => $response,
            $response->unauthorized(), $response->forbidden() => throw new DoajRefused(__('plugins.importexport.doaj.error.unauthorized')),
            $response->clientError() && ! $response->tooManyRequests() => throw new DoajRefused(__('plugins.importexport.doaj.register.error.mdsError', [
                'param' => $this->reason($response)." ({$response->status()})",
            ])),
            default => throw new DoajUnavailable("DOAJ answered with {$response->status()}."),
        };
    }

    private function reason(Response $response): string
    {
        $error = $response->json('error');

        return str_replace($this->key, '…', Str::limit(Html::text(is_string($error) ? $error : $response->body()), 500));
    }

    private static function key(Journal $journal): ?string
    {
        return app(PluginManager::class)->settings('doaj', $journal)->get('api_key');
    }
}
