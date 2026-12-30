<?php

namespace Pkp\Core\References;

use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Pkp\Core\Orcid\OrcidSettings;

/** How the authors of a reference write their names themselves. */
final readonly class OrcidNames
{
    /** Without an account ORCID allows 25,000 a day. */
    private const int PER_DAY = 24_500;

    /** @return array{givenName: string, familyName: string|null}|array{orcid: null}|array{} what to change: the iD goes if ORCID does not know it. Nothing if the name is private or the day has had enough questions */
    public function of(string $orcid, ?OrcidSettings $settings): array
    {
        if (! RateLimiter::attempt('references:orcid-day', self::PER_DAY, fn () => true, 86400)) {
            return [];
        }

        // The iDs of the test website mean nothing here.
        $settings = $settings?->isSandbox() === false ? $settings : null;
        $token = $settings === null ? null : $this->token($settings);
        $url = ($token === null ? 'https://pub.orcid.org/' : $settings->api()).'v3.0/'.basename($orcid).'/person';

        try {
            $person = Service::get('orcid', 11, $url, token: $token);
        } catch (RequestException $exception) {
            if ($token !== null && $exception->response->status() === 401) {
                Cache::forget($this->key($settings));
            }

            throw $exception;
        }

        if ($person === null) {
            return ['orcid' => null];
        }

        $givenName = $person['name']['given-names']['value'] ?? null;

        return filled($givenName) ? ['givenName' => $givenName, 'familyName' => $person['name']['family-name']['value'] ?? null] : [];
    }

    /** With the account of the context, if it has one. Only to read what is public. */
    private function token(OrcidSettings $settings): ?string
    {
        $token = Cache::remember($this->key($settings), now()->addDay(), function () use ($settings) {
            $token = Http::asForm()->acceptJson()->timeout(20)->connectTimeout(10)->post($settings->api().'oauth/token', [
                ...$settings->credentials(), 'grant_type' => 'client_credentials', 'scope' => '/read-public',
            ])->json('access_token');

            // The cache can be a table that others read.
            return is_string($token) ? encrypt($token) : '';
        });

        return $token === '' ? null : decrypt($token);
    }

    private function key(OrcidSettings $settings): string
    {
        return 'orcid-read-public:'.sha1($settings->clientId);
    }
}
