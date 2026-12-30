<?php

namespace Tests\Feature;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\Doi;
use Tests\TestCase;

/** Preprints on the ORCID records of their authors. */
final class OrcidTest extends TestCase
{
    public function test_a_posted_preprint_is_added_to_the_records_of_its_authors(): void
    {
        $this->server->update(['orcid_enabled' => true, 'orcid_api_type' => 'memberSandbox', 'orcid_client_id' => 'APP-1', 'orcid_client_secret' => 'secret', 'enable_dois' => true]);
        $this->publication()->update([
            'status' => PublicationStatus::Published, 'date_published' => '2026-03-01',
            'doi_id' => Doi::factory()->create(['context_id' => $this->server->id, 'doi' => '10.1234/moss'])->doi_id,
        ]);
        $contributor = Contributor::factory()->create(['publication_id' => $this->publication()->id, 'email' => 'vexley@example.org']);
        $contributor->update([
            'orcid' => 'https://sandbox.orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true, 'orcid_access_token' => 'token',
            'orcid_access_scope' => '/activities/update', 'orcid_access_expires_on' => now()->addYear()->toDateTimeString(),
        ]);
        $works = 'https://api.sandbox.orcid.org/v3.0/0000-0002-1825-0097/work';
        Http::preventStrayRequests();
        Http::fake([$works => Http::response('', 201, ['Location' => "$works/7"])]);

        PublicationPublished::dispatch($this->publication(), $this->manager);

        $this->assertSame('7', $contributor->fresh()->orcid_work_put_code);
        Http::assertSent(fn (Request $request) => $request['type'] === 'preprint' && $request['title']['title']['value'] === 'On moss'
            && $request['journal-title']['value'] === 'Moss Preprints' && $request['external-ids']['external-id'][0]['external-id-value'] === '10.1234/moss');
    }
}
