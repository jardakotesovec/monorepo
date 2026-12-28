<?php

namespace Tests\Feature\Publications;

use App\Actions\Publications\CreateVersion;
use App\Enums\CitationProcessingStatus;
use App\Enums\CitationSourceType;
use App\Enums\CitationType;
use App\Jobs\LookUpReference;
use App\Models\Citation;
use App\Models\Publication;
use Illuminate\Http\Client\Request;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;

/** What Crossref, OpenAlex and ORCID know about the references of an article. */
final class ReferenceLookUpTest extends PublicationTestCase
{
    private const string TEXT = 'Silva, A. & Chen, B. (2020). Salt & water in moss. Journal of Moss 3(2), 10-18.';

    private Publication $publication;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Queue::fake();
        $this->journal->update(['citations_metadata_lookup' => true, 'contact_email' => 'office@example.org']);
        $this->publication = $this->submission()->currentPublication;
        $this->actAs($this->manager);
    }

    public function test_a_reference_is_found_and_structured(): void
    {
        $this->putJson($this->toPublication($this->publication, 'citations'), ['text' => self::TEXT])->assertOk()->assertJsonPath('data.0.processingStatus', 'queued');
        Queue::assertPushed(LookUpReference::class, 1);
        $this->fakeServices();

        $citation = $this->lookUp();
        $this->assertSame(CitationProcessingStatus::Processed, $citation->processing_status);
        $this->assertSame('10.1234/moss', $citation->doi);
        $this->assertSame('Salt & water in moss', $citation->title);
        $this->assertSame([CitationType::JournalArticle, CitationSourceType::Journal, '3', '2', '10', '18'], [$citation->type, $citation->source_type, $citation->volume, $citation->issue, $citation->first_page, $citation->last_page]);
        $this->assertSame('2020-05-01', $citation->publication_date->toDateString());
        // As she writes herself, and he as OpenAlex has him.
        $this->assertSame([['Ana Maria', 'Silva'], ['Bo', 'Chen']], array_map(fn (array $author) => [$author['givenName'], $author['familyName']], $citation->authors));
        $this->assertTrue($citation->is_structured);
        Http::assertSent(fn (Request $request) => str_starts_with($request->url(), 'https://api.crossref.org/works') && $request['mailto'] === 'office@example.org' && $request['query.bibliographic'] === self::TEXT);

        // It is done. The same list again asks nobody.
        $count = Http::recorded()->count();
        $this->lookUp();
        $this->putJson($this->toPublication($this->publication, 'citations'), ['text' => self::TEXT]);
        Queue::assertPushed(LookUpReference::class, 1);
        $this->assertCount($count, Http::recorded());
    }

    public function test_an_uncertain_answer_is_not_used(): void
    {
        $citation = $this->citation(self::TEXT);
        $work = $this->crossrefWork();
        Http::fake(['api.crossref.org/*' => Http::sequence()
            ->push($this->crossref(['score' => 60] + $work))
            ->push($this->crossref(['title' => ['Something else']] + $work))
            ->push($this->crossref(['author' => [['family' => 'Silva'], ['family' => 'Novak']]] + $work))
            ->push($this->crossref(null))]);

        for ($i = 0; $i < 4; $i++) {
            $citation->update(['processing_status' => CitationProcessingStatus::Queued]);
            $this->assertNull($this->lookUp()->doi);
        }

        $this->assertSame(CitationProcessingStatus::Processed, $citation->fresh()->processing_status);
        $this->assertFalse($citation->fresh()->is_structured);
    }

    public function test_changes_by_hand_stay_until_somebody_starts_again(): void
    {
        $citation = $this->citation(self::TEXT, ['doi' => '10.1234/typed', 'title' => 'My title', 'volume' => '99']);
        $this->fakeServices();

        $this->lookUp();
        $this->assertSame(['10.1234/typed', 'My title', '99', '2'], array_values($citation->fresh()->only(['doi', 'title', 'volume', 'issue'])));
        Http::assertNotSent(fn (Request $request) => str_contains($request->url(), 'crossref'));

        $this->postJson($this->toPublication($this->publication, "citations/$citation->id/reprocess"))->assertOk()
            ->assertJsonPath('data.title', null)->assertJsonPath('data.processingStatus', 'queued')->assertJsonPath('data.rawCitation', self::TEXT);
        $this->assertSame('Salt & water in moss', $this->lookUp()->title);

        $this->postJson($this->toPublication($this->publication, 'citations/reprocess'))->assertOk()->assertJsonPath('data.0.doi', null);
        $this->journal->update(['citations_metadata_lookup' => false]);
        $this->postJson($this->toPublication($this->publication, 'citations/reprocess'))->assertConflict()->assertJsonPath('code', 'lookup_disabled');
        $this->actAs($this->author($this->publication->submission, canEdit: false));
        $this->postJson($this->toPublication($this->publication, 'citations/reprocess'))->assertForbidden();
    }

    public function test_it_goes_on_where_a_service_failed(): void
    {
        $citation = $this->citation(self::TEXT);
        Http::fake([
            'api.crossref.org/*' => Http::response($this->crossref($this->crossrefWork())),
            'api.openalex.org/*' => Http::sequence()->push('', 500)->push('', 429, ['Retry-After' => '30'])->push($this->openAlexWork()),
            'pub.orcid.org/*' => Http::response('', 404),
        ]);

        $this->assertThrows(fn () => $this->lookUp(), RequestException::class);
        $this->assertSame(CitationProcessingStatus::Crossref, $citation->fresh()->processing_status);

        $job = new LookUpReference($citation->id)->withFakeQueueInteractions();
        app()->call([$job, 'handle']);
        $job->assertReleased(30);

        $done = $this->lookUp();
        $this->assertSame('Salt & water in moss', $done->title);
        // ORCID does not know this iD.
        $this->assertNull($done->authors[0]['orcid']);
        $this->assertSame('Silva', $done->authors[0]['familyName']);
        $this->assertSame(CitationProcessingStatus::Processed, $citation->fresh()->processing_status);
        $this->assertCount(1, Http::recorded(fn (Request $request) => str_contains($request->url(), 'crossref')));

        new LookUpReference($citation->id)->failed(null);
        $this->assertSame(CitationProcessingStatus::Failed, $citation->fresh()->processing_status);
    }

    public function test_nobody_is_asked_if_the_journal_does_not_want_it(): void
    {
        $this->journal->update(['citations_metadata_lookup' => false]);
        $this->postJson($this->toPublication($this->publication, 'citations'), ['text' => 'Silva 2020. doi:10.1234/abc'])->assertOk()->assertJsonPath('data.0.doi', '10.1234/abc');
        Queue::assertNothingPushed();

        $this->journal->update(['citations_metadata_lookup' => true]);
        config(['ojs.sandbox' => true]);
        $this->postJson($this->toPublication($this->publication, 'citations'), ['text' => 'Chen 2021'])->assertOk();
        Queue::assertNothingPushed();
        $this->lookUp();
        Http::assertNothingSent();
    }

    public function test_the_own_account_at_orcid_is_used_to_read(): void
    {
        $this->journal->update(['orcid_enabled' => true, 'orcid_api_type' => 'memberProduction', 'orcid_client_id' => 'APP-1', 'orcid_client_secret' => 'client-secret']);
        $this->citation(self::TEXT, ['doi' => '10.1234/moss']);
        Http::fake([
            'api.openalex.org/*' => Http::response($this->openAlexWork()),
            'api.orcid.org/oauth/token' => Http::response(['access_token' => 'read-token']),
            'api.orcid.org/v3.0/*' => Http::response(['name' => ['given-names' => ['value' => 'Ana Maria'], 'family-name' => ['value' => 'Silva']]]),
        ]);

        $this->assertSame('Ana Maria', $this->lookUp()->authors[0]['givenName']);
        Http::assertSent(fn (Request $request) => $request->url() === 'https://api.orcid.org/v3.0/0000-0002-1825-0097/person' && $request->hasHeader('Authorization', 'Bearer read-token'));
    }

    public function test_a_version_made_in_the_meantime_is_looked_up_as_well(): void
    {
        $this->publication->update($this->numbered());
        $this->citation(self::TEXT, ['processing_status' => CitationProcessingStatus::Queued]);
        $this->citation('Done', ['processing_status' => CitationProcessingStatus::Processed, 'seq' => 2]);
        $copy = app(CreateVersion::class)->handle($this->publication->fresh(), null, true, $this->manager);

        Queue::assertPushed(LookUpReference::class, 1);
        Queue::assertPushed(LookUpReference::class, fn (LookUpReference $job) => $job->citationId === $copy->citations()->first()->id);
    }

    /** @param array<string, mixed> $attributes */
    private function citation(string $text, array $attributes = []): Citation
    {
        return $this->publication->citations()->create(['raw_citation' => $text, 'seq' => 1, 'processing_status' => CitationProcessingStatus::Queued, ...$attributes]);
    }

    private function lookUp(): Citation
    {
        $citation = $this->publication->citations()->first();
        app()->call([new LookUpReference($citation->id), 'handle']);

        return $citation->fresh();
    }

    private function fakeServices(): void
    {
        Http::fake([
            'api.crossref.org/*' => Http::response($this->crossref($this->crossrefWork())),
            'api.openalex.org/works/doi:*' => Http::response($this->openAlexWork()),
            'pub.orcid.org/v3.0/0000-0002-1825-0097/person' => Http::response(['name' => ['given-names' => ['value' => 'Ana Maria'], 'family-name' => ['value' => 'Silva']]]),
        ]);
    }

    /** @return array<string, mixed> */
    private function crossref(?array $work): array
    {
        return ['status' => 'ok', 'message' => ['items' => $work === null ? [] : [$work]]];
    }

    /** @return array<string, mixed> */
    private function crossrefWork(): array
    {
        return ['score' => 140.5, 'DOI' => '10.1234/moss', 'title' => ['Salt &amp; Water in Moss'], 'author' => [['family' => 'Silva'], ['family' => 'Chen']]];
    }

    /** @return array<string, mixed> */
    private function openAlexWork(): array
    {
        return [
            'id' => 'https://openalex.org/W1', 'title' => 'Salt & water in moss', 'publication_date' => '2020-05-01', 'type' => 'article', 'ids' => ['wikidata' => 'javascript:alert(1)'],
            'biblio' => ['volume' => '3', 'issue' => '2', 'first_page' => '10', 'last_page' => '18'],
            'locations' => [['source' => ['display_name' => 'Journal of Moss', 'issn_l' => '2049-3630', 'type' => 'journal', 'host_organization_name' => 'Moss Society']]],
            'authorships' => [
                ['author' => ['display_name' => 'A. Silva', 'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'id' => 'https://openalex.org/A1']],
                ['author' => ['display_name' => 'Chen, Bo', 'orcid' => null]],
            ],
        ];
    }
}
