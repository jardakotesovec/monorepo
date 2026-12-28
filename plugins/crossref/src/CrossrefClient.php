<?php

namespace Crossref;

use App\Dois\DepositRefused;
use Closure;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * The services of Crossref, with the account of one journal.
 * https://www.crossref.org/documentation/register-maintain-records/
 */
final readonly class CrossrefClient
{
    public function __construct(private Account $account) {}

    /**
     * Crossref works on it while we wait, and then says what came out.
     *
     * @return DepositAnswer|null null if there was no answer in time, or none that tells something. Ask later with result()
     *
     * @throws DepositRefused
     */
    public function deposit(string $xml, string $batchId): ?DepositAnswer
    {
        try {
            $response = $this->http()->timeout(90)
                ->attach('mdFile', $xml, "$batchId.xml", ['Content-Type' => 'application/xml'])
                ->post($this->host('api').'/v2/deposits', [
                    'operation' => 'doMDUpload', 'usr' => $this->account->username, 'pwd' => $this->account->password,
                ]);
        } catch (ConnectionException $exception) {
            // It was sent. Whoever gets no connection at all tries it again.
            if (str_contains($exception->getMessage(), 'Operation timed out')) {
                return null;
            }

            throw $exception;
        }

        return $this->read($response);
    }

    /** What has become of an earlier deposit. */
    public function result(string $batchId): ?DepositAnswer
    {
        return $this->read($this->http()->timeout(30)->asForm()->post($this->host('doi').'/servlet/submissionDownload', [
            'doi_batch_id' => $batchId, 'type' => 'result', 'usr' => $this->account->username, 'pwd' => $this->account->password,
        ]));
    }

    /** @return array<string, string> DOIs that Crossref has found for the references of an article, by the keys of the deposit */
    public function matchedReferences(string $doi): array
    {
        $response = $this->ask(fn (PendingRequest $http) => $http
            ->withQueryParameters(['doi' => $doi, 'usr' => $this->account->username, 'pwd' => $this->account->password])
            ->post($this->host('doi').'/getResolvedRefs'));

        return $response->collect('matched-references')
            ->filter(fn (mixed $match) => is_array($match) && is_scalar($match['key'] ?? null) && is_string($match['doi'] ?? null))
            ->mapWithKeys(fn (array $match) => [(string) $match['key'] => $match['doi']])
            ->all();
    }

    /** The list of what cites an article, as XML. Null if Crossref does not know the DOI. */
    public function citedBy(string $doi): ?string
    {
        // There is no such service for tests.
        $response = $this->ask(fn (PendingRequest $http) => $http->accept('application/xml')
            ->get('https://doi.crossref.org/servlet/getForwardLinks', ['usr' => $this->account->username, 'pwd' => $this->account->password, 'doi' => $doi]));

        return $response->notFound() ? null : $response->body();
    }

    /** @throws DepositRefused */
    private function read(Response $response): ?DepositAnswer
    {
        if ($response->unauthorized()) {
            throw new DepositRefused($this->account->isTest
                ? __('plugins.importexport.crossref.settings.form.testModeActive')
                : __('plugins.importexport.crossref.export.error.unauthorized'));
        }

        // Crossref says in its usual way why it refuses something.
        $answer = DepositAnswer::read($response->body());

        if ($response->forbidden() && $answer !== null) {
            throw new DepositRefused($answer->messages === [] ? __('doi.error.depositFailed') : implode("\n", $answer->messages));
        }

        $response->throw();

        return $answer;
    }

    /**
     * The password is in the address of these services, so no exception that
     * tells the address may get into a log.
     *
     * @param  Closure(PendingRequest): Response  $request
     *
     * @throws CrossrefUnavailable
     */
    private function ask(Closure $request): Response
    {
        try {
            $response = $request($this->http()->timeout(20));

            return $response->notFound() ? $response : $response->throw();
        } catch (ConnectionException) {
            throw new CrossrefUnavailable;
        } catch (RequestException $exception) {
            throw new CrossrefUnavailable("Crossref answered with {$exception->response->status()}.");
        }
    }

    private function http(): PendingRequest
    {
        return Http::connectTimeout(5);
    }

    private function host(string $name): string
    {
        return $this->account->isTest ? 'https://test.crossref.org' : "https://$name.crossref.org";
    }
}
