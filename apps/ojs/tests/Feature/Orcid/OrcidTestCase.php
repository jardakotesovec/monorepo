<?php

namespace Tests\Feature\Orcid;

use Illuminate\Support\Facades\Http;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Tests\Feature\Publications\PublicationTestCase;

abstract class OrcidTestCase extends PublicationTestCase
{
    protected const string ID = '0000-0002-1825-0097';

    protected const string TOKEN = '11111111-2222-3333-4444-555555555555';

    protected const string API = 'https://api.sandbox.orcid.org/';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->journal->update([
            'orcid_enabled' => true, 'orcid_api_type' => 'memberSandbox', 'orcid_client_id' => 'APP-1', 'orcid_client_secret' => 'client-secret',
            'orcid_city' => 'Brno', 'country' => 'CZ', 'online_issn' => '2049-3630', 'contact_email' => 'office@example.org', 'contact_name' => 'Office',
        ]);
    }

    /** @return array<string, mixed> what ORCID answers to a code */
    protected function tokenAnswer(string $scope = '/activities/update'): array
    {
        return ['access_token' => self::TOKEN, 'token_type' => 'bearer', 'refresh_token' => 'refresh-1', 'expires_in' => 631138518, 'scope' => $scope, 'name' => 'Ana Silva', 'orcid' => self::ID];
    }

    protected function connected(Publication $publication, array $attributes = []): Contributor
    {
        return $this->contributor($publication, [...self::access(), ...$attributes])->fresh();
    }

    /** @return array<string, mixed> */
    protected static function access(): array
    {
        return [
            'orcid' => 'https://sandbox.orcid.org/'.self::ID, 'is_orcid_verified' => true, 'orcid_access_token' => self::TOKEN,
            'orcid_access_scope' => '/activities/update', 'orcid_access_expires_on' => now()->addYear()->toDateTimeString(),
        ];
    }

    protected function reviewer(): User
    {
        return User::factory()->create(self::access())->fresh();
    }
}
