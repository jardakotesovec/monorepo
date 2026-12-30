<?php

namespace Pkp\Core\Orcid;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Pkp\Core\Rules\Orcid;
use SensitiveParameter;

/**
 * Everything that is asked of ORCID. See https://info.orcid.org/documentation.
 *
 * A refusal is an OrcidRefused. If ORCID cannot be reached or is out of order,
 * the exceptions of Laravel's client get through, so that a job is tried again.
 */
final readonly class OrcidService
{
    public function __construct(private OrcidLog $log) {}

    /**
     * Turns the code, with which somebody comes back from ORCID, into what they allowed.
     *
     * @throws OrcidRefused|ConnectionException|RequestException
     */
    public function exchange(OrcidSettings $settings, #[SensitiveParameter] string $code): OrcidGrant
    {
        $response = $this->client()->asForm()->post($settings->api().'oauth/token', [
            ...$settings->credentials(), 'grant_type' => 'authorization_code', 'code' => $code,
        ]);
        $this->note($settings, 'POST oauth/token', $response);

        if ($response->failed()) {
            $response->throwIfServerError();

            throw new OrcidRefused(__($response->json('error') === 'invalid_client' || $response->status() === 401 ? 'orcid.invalidClient' : 'orcid.authFailure'));
        }

        $orcid = $settings->website().$response->json('orcid');

        if (blank($response->json('access_token')) || Validator::make(['orcid' => $orcid], ['orcid' => new Orcid])->fails()) {
            throw new OrcidRefused(__('orcid.authFailure'));
        }

        return new OrcidGrant(
            $orcid,
            $response->json('access_token'),
            $response->json('refresh_token'),
            (string) $response->json('scope'),
            now()->addSeconds((int) $response->json('expires_in')),
        );
    }

    /** The person does not want the context to have access any more. */
    public function revoke(OrcidSettings $settings, #[SensitiveParameter] string $token): void
    {
        $response = $this->client()->asForm()->post($settings->website().'oauth/revoke', [...$settings->credentials(), 'token' => $token]);
        $this->note($settings, 'POST oauth/revoke', $response);
        $response->throw();
    }

    /**
     * What the person shows everybody of themselves, to fill in a form.
     *
     * @return array{givenName: string|null, familyName: string|null, email: string|null, country: string|null, affiliation: string|null}
     */
    public function profile(OrcidSettings $settings, OrcidGrant $grant): array
    {
        $person = $this->read($settings, $grant->accessToken, basename($grant->orcid).'/person') ?? [];
        $employments = $this->read($settings, $grant->accessToken, basename($grant->orcid).'/employments') ?? [];
        $text = fn (array $data, string $key) => is_string($value = data_get($data, $key)) ? mb_substr($value, 0, 255) : null;

        return [
            'givenName' => $text($person, 'name.given-names.value'),
            'familyName' => $text($person, 'name.family-name.value'),
            'email' => $text($person, 'emails.email.0.email'),
            'country' => $text($person, 'addresses.address.0.country.value'),
            'affiliation' => $text($employments, 'affiliation-group.0.summaries.0.employment-summary.organization.name'),
        ];
    }

    /**
     * Something on a record, e.g. "0000-0002-1825-0097/person". Null if it cannot be read.
     *
     * @return array<string, mixed>|null
     */
    public function read(OrcidSettings $settings, #[SensitiveParameter] string $token, string $path): ?array
    {
        $response = $this->client()->withToken($token)->get($settings->api()."v3.0/$path");
        $this->note($settings, "GET $path", $response);

        return $response->successful() && is_array($response->json()) ? $response->json() : null;
    }

    /**
     * Adds a work or a review to a record, or changes the one that was added before.
     *
     * @param  'work'|'peer-review'  $kind
     * @param  array<string, mixed>  $entry
     * @param  string|null  $putCode  the number that ORCID gave it
     * @return string its number
     *
     * @throws OrcidRefused|ConnectionException|RequestException
     */
    public function write(OrcidSettings $settings, string $orcid, #[SensitiveParameter] string $token, string $kind, array $entry, ?string $putCode): string
    {
        $path = basename($orcid)."/$kind";
        $request = $this->client()->withToken($token)->contentType('application/vnd.orcid+json');
        $response = $putCode === null
            ? $request->post($settings->api()."v3.0/$path", $entry)
            : $request->put($settings->api()."v3.0/$path/$putCode", ['put-code' => (int) $putCode, ...$entry]);
        $this->note($settings, $putCode === null ? "POST $path" : "PUT $path/$putCode", $response);

        // It got there before, but the answer was lost on the way.
        if ($response->status() === 409 && $putCode === null && preg_match('/put-code (\d+)/', (string) $response->json('developer-message'), $matches)) {
            return $this->write($settings, $orcid, $token, $kind, $entry, $matches[1]);
        }

        return match (true) {
            $response->successful() => $putCode ?? $this->newCode($response),
            $response->serverError(), $response->status() === 429 => throw new RequestException($response),
            $response->status() === 401 => throw new OrcidRefused(__('orcid.deposit.accessLost'), isAccessLost: true),
            $response->status() === 404 && $putCode !== null => throw new OrcidRefused(__('orcid.deposit.gone'), isGone: true),
            default => throw new OrcidRefused(__('orcid.deposit.refused', ['reason' => $this->reason($response)])),
        };
    }

    private function client(): PendingRequest
    {
        return Http::acceptJson()->timeout(20)->connectTimeout(10);
    }

    /** ORCID answers with the address of the new entry, which ends with its number. */
    private function newCode(Response $response): string
    {
        $code = basename((string) parse_url($response->header('Location'), PHP_URL_PATH));

        return ctype_digit($code) ? $code : throw new OrcidRefused(__('orcid.deposit.refused', ['reason' => 'HTTP '.$response->status()]));
    }

    private function reason(Response $response): string
    {
        $reason = $response->json('user-message') ?? $response->json('developer-message') ?? $response->json('error_description');

        return is_string($reason) ? mb_substr($reason, 0, 500) : 'HTTP '.$response->status();
    }

    private function note(OrcidSettings $settings, string $request, Response $response): void
    {
        $response->successful()
            ? $this->log->info($settings, "$request: {$response->status()}")
            : $this->log->error($settings, "$request: {$response->status()} {$this->reason($response)}");
    }
}
