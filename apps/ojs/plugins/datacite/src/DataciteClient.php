<?php

namespace Datacite;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Pkp\Core\Dois\DepositRefused;
use Pkp\Core\Support\Html;

/** The MDS API of DataCite with the account of one journal. https://support.datacite.org/docs/mds-api-guide */
final readonly class DataciteClient
{
    public function __construct(private Account $account) {}

    /**
     * Sending the same again changes nothing.
     *
     * @throws DepositRefused
     */
    public function register(string $doi, string $address, string $xml): void
    {
        $this->check($this->api()->withBody($xml, 'application/xml;charset=UTF-8')->post('/metadata'));
        $this->check($this->api()->withBody("doi=$doi\nurl=$address", 'text/plain;charset=UTF-8')->post('/doi'));
    }

    /** @throws DepositRefused */
    private function check(Response $response): void
    {
        if ($response->unauthorized()) {
            throw new DepositRefused(__('plugins.generic.datacite.error.unauthorized'));
        }

        // It is too much at once, not wrong.
        if ($response->clientError() && ! $response->tooManyRequests()) {
            throw new DepositRefused(__('plugins.generic.datacite.error.refused', ['reason' => Str::limit(Html::text($response->body()), 500), 'status' => $response->status()]));
        }

        $response->throw();
    }

    private function api(): PendingRequest
    {
        return Http::baseUrl($this->account->isTest ? 'https://mds.test.datacite.org' : 'https://mds.datacite.org')
            ->withBasicAuth($this->account->username, $this->account->password)
            ->connectTimeout(5)->timeout(30);
    }
}
