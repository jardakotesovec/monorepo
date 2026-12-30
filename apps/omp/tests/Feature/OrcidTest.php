<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\OrcidDepositRequested;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Models\Contributor;
use Tests\TestCase;

/** ORCID confirms the iDs of authors. Books are not sent there. */
final class OrcidTest extends TestCase
{
    public function test_no_book_is_sent_to_the_records_of_its_authors(): void
    {
        $this->press->update(['orcid_enabled' => true, 'orcid_api_type' => 'memberSandbox', 'orcid_client_id' => 'APP-1', 'orcid_client_secret' => 'secret']);
        $this->publication()->update(['status' => PublicationStatus::Published, 'date_published' => '2026-03-01']);
        $contributor = Contributor::factory()->create(['publication_id' => $this->publication()->id, 'email' => 'vexley@example.org']);
        $contributor->update([
            'orcid' => 'https://sandbox.orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true, 'orcid_access_token' => 'token',
            'orcid_access_scope' => '/activities/update', 'orcid_access_expires_on' => now()->addYear()->toDateTimeString(),
        ]);
        Http::fake();

        PublicationPublished::dispatch($this->publication(), $this->manager);
        OrcidDepositRequested::dispatch($contributor, true);
        Http::assertNothingSent();

        $this->as($this->manager);
        $this->postJson($this->toPublication("contributors/$contributor->id/orcid/deposit"))->assertConflict();
    }
}
