<?php

namespace Tests\Feature\Plugins\Crossref;

use App\Enums\RelationStatus;
use Crossref\Jobs\MatchReferences;
use DOMXPath;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Enums\CitationType;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Enums\DoiStatus;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Xml\XmlDocument;
use Pkp\Galleys\Galley;
use Tests\PostsPreprints;
use Tests\TestCase;

/**
 * What a server sends to Crossref. That the client understands its answers is tested in OJS. The schema needs XSD 1.1, which
 * libxml cannot read, so no test checks the record against it: preprint.xml was, when it was made.
 */
final class CrossrefTest extends TestCase
{
    use PostsPreprints;

    private const string DEPOSITS = 'https://api.crossref.org/v2/deposits';

    private const string REGISTERED = '<doi_batch_diagnostic><submission_id>777</submission_id><batch_id>x</batch_id>'
        .'<record_diagnostic status="Success"><doi>10.1234/v1</doi><msg>Successfully added</msg><citations_diagnostic deferred="1"/></record_diagnostic>'
        .'<batch_data><warning_count>0</warning_count><failure_count>0</failure_count></batch_data></doi_batch_diagnostic>';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['pkp.sandbox' => false]);
        $this->server->forceFill([
            'enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => ['publication', 'representation'], 'doi_versioning' => false, 'registration_agency' => 'crossrefplugin',
        ])->save();
        app(PluginManager::class)->settings('crossref', $this->server)->setEnabled(true);
        $this->configure(['depositor_name' => 'Moss Society', 'depositor_email' => 'doi@example.org', 'username' => 'user', 'password' => 'hush']);
    }

    public function test_a_preprint_is_posted_content(): void
    {
        $preprint = $this->fullPreprint();
        $preprint->currentPublication()->sole()->update(['relation_status' => RelationStatus::Published, 'vor_doi' => 'https://doi.org/10.5555/article']);

        $this->assertXmlIs('preprint.xml', $this->export($preprint));
    }

    /** Crossref keeps the last of several records of a DOI, so there may be only one. */
    public function test_versions_with_one_doi_have_one_record_of_the_newest(): void
    {
        $preprint = $this->fullPreprint();
        $this->nextVersion($preprint, ['title' => ['en' => 'Moss, once more'], 'prefix' => null]);

        $xml = $this->export($preprint);
        $this->assertSame(['Moss, once more'], $this->values($xml, '//c:posted_content/c:titles/c:title'));
        $this->assertSame(["http://localhost/moss/preprint/view/$preprint->id"], $this->values($xml, '//c:posted_content/c:doi_data/c:resource'));
        $this->assertSame([], $this->values($xml, '//rel:intra_work_relation'));
    }

    /** As in version 3: not to the one before. */
    public function test_every_earlier_version_is_one_of_the_current_version(): void
    {
        $this->server->forceFill(['doi_versioning' => true])->save();
        $preprint = $this->fullPreprint();
        $first = $preprint->currentPublication()->sole();
        $this->nextVersion($preprint, ['version_major' => 2, 'doi_id' => $this->doi('v2')->id]);
        $third = $this->nextVersion($preprint, ['version_major' => 3, 'doi_id' => $this->doi('v3')->id]);

        $xml = $this->export($preprint);
        $this->assertSame(['10.1234/v3', '10.1234/v2', '10.1234/v1'], $this->values($xml, '//c:posted_content/c:doi_data/c:doi'));
        $this->assertSame([], $this->values($xml, '//c:posted_content[1]//rel:intra_work_relation'));
        $this->assertSame(['10.1234/v3'], $this->values($xml, '//c:posted_content[2]//rel:intra_work_relation[@relationship-type = "isVersionOf"]'));
        $this->assertSame(['10.1234/v3'], $this->values($xml, '//c:posted_content[3]//rel:intra_work_relation[@relationship-type = "isVersionOf"]'));
        $this->assertSame("http://localhost/moss/preprint/view/$preprint->id/version/$third->id", $this->values($xml, '//c:posted_content[1]/c:doi_data/c:resource')[0]);
        $this->assertSame("http://localhost/moss/preprint/view/$preprint->id/version/$first->id", $this->values($xml, '//c:posted_content[3]/c:doi_data/c:resource')[0]);
    }

    /** Only its own record says that it is an earlier version, so Crossref needs this one again. */
    public function test_an_earlier_version_is_sent_again_with_the_new_one(): void
    {
        $this->server->forceFill(['doi_versioning' => true])->save();
        $preprint = $this->fullPreprint();
        Doi::query()->update(['status' => DoiStatus::Registered]);
        $second = $this->nextVersion($preprint, ['version_major' => 2, 'doi_id' => $this->doi('v2')->id]);
        PublicationPublished::dispatch($second, $this->manager);
        Http::fake([self::DEPOSITS => Http::response(self::REGISTERED)]);

        $this->as($this->manager)->postJson($this->url('dois/depositAll'))->assertAccepted();

        Http::assertSentCount(1);
        $sent = $this->sent(Http::recorded()->sole()[0]);
        $this->assertSame(['10.1234/v2', '10.1234/v1'], $this->values($sent, '//c:posted_content/c:doi_data/c:doi'));
        $this->assertSame(['10.1234/v2'], $this->values($sent, '//c:posted_content[2]//rel:intra_work_relation[@relationship-type = "isVersionOf"]'));
    }

    /** People have stored it in several ways. Crossref connects the two only by the DOI alone. */
    #[TestWith(['https://doi.org/10.5555/article', ['10.5555/article']])]
    #[TestWith([' http://dx.doi.org/10.5555%2Farticle', ['10.5555/article']])]
    #[TestWith(['10.5555/article', ['10.5555/article']])]
    #[TestWith(['https://journal.example/article/view/5', []])]
    public function test_the_article_is_named_by_its_doi(string $stored, array $named): void
    {
        $preprint = $this->fullPreprint();
        $preprint->currentPublication()->sole()->update(['relation_status' => RelationStatus::Published, 'vor_doi' => $stored]);

        $this->assertSame($named, $this->values($this->export($preprint), '//rel:intra_work_relation[@relationship-type = "isPreprintOf"]'));
    }

    public function test_the_article_is_named_as_long_as_the_preprint_says_that_there_is_one(): void
    {
        $preprint = $this->fullPreprint();
        $preprint->currentPublication()->sole()->update(['relation_status' => RelationStatus::NotPublished, 'vor_doi' => 'https://doi.org/10.5555/article']);

        $this->assertSame([], $this->values($this->export($preprint), '//rel:intra_work_relation'));
    }

    public function test_a_deposit_is_registered(): void
    {
        $preprint = $this->fullPreprint();
        Http::fake([self::DEPOSITS => Http::response(self::REGISTERED)]);

        $this->as($this->manager)->postJson($this->url('dois/deposit'), ['submissionIds' => [$preprint->id]])->assertSuccessful();

        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::DEPOSITS
            && preg_match('~<doi_batch_id>mp-\w+-records</doi_batch_id>~', $this->sent($request)) === 1);
        $doi = Doi::where('doi', '10.1234/v1')->sole();
        $this->assertSame([DoiStatus::Registered, 'crossrefplugin', '777'], [$doi->status, $doi->registration_agency, $doi->registration_reference]);
        // Crossref takes no DOIs of full texts by themselves.
        $this->assertSame(DoiStatus::Unregistered, Doi::where('doi', '10.1234/pdf')->sole()->status);
        $this->assertTrue($preprint->refresh()->getAttribute(MatchReferences::FIELD));
    }

    public function test_a_server_needs_no_publisher_and_no_issn(): void
    {
        $this->server->forceFill(['publisher_institution' => null])->save();
        $agency = fn () => $this->as($this->manager)->getJson($this->url('dois'))->assertOk()->json('data.registrationAgency');

        $this->assertSame([true, []], [$agency()['isConfigured'], $agency()['problems']]);
        $this->configure(['depositor_email' => null]);
        $this->assertSame([false, ['Please enter the depositor email.']], [$agency()['isConfigured'], $agency()['problems']]);
    }

    public function test_its_settings_are_those_of_a_server(): void
    {
        $fields = $this->as($this->manager)->getJson($this->url('plugins/crossref/settings'))->assertOk()->assertDontSee('hush')->json('data.values');

        $this->assertSame(['depositorEmail', 'depositorName', 'testMode', 'username'], collect($fields)->keys()->sort()->values()->reject('password')->values()->all());
        $this->assertStringContainsString('with Crossref from OPS', __('plugins.importexport.crossref.registrationIntro'));
    }

    public function test_the_dois_that_crossref_has_found_for_references_are_kept(): void
    {
        $preprint = $this->fullPreprint();
        $reference = Citation::query()->orderBy('citation_id')->firstOrFail();
        MatchReferences::expect($preprint);
        Http::fake(['https://doi.crossref.org/getResolvedRefs*' => Http::response(['matched-references' => [['key' => (string) $reference->id, 'doi' => '10.5555/atoms']]])]);

        app(CurrentContext::class)->run($this->server, fn () => MatchReferences::dispatchSync($this->server->id));

        $this->assertSame('10.5555/atoms', $reference->refresh()->doi);
        $this->assertFalse($preprint->refresh()->getAttribute(MatchReferences::FIELD));
    }

    private function fullPreprint(): Submission
    {
        $preprint = $this->preprint('Salt &amp; <i>Moss</i>', '2025-03-04');
        $version = $preprint->currentPublication()->sole();
        $version->forceFill([
            'title' => ['en' => 'Salt &amp; <i>Moss</i>', 'fr_CA' => 'Sel et mousse'], 'subtitle' => ['en' => 'A Study'], 'prefix' => ['en' => 'The'],
            'abstract' => ['en' => '<p>First.</p><p>Second <b>bold</b>.</p>', 'fr_CA' => '<p>Premier.</p>'],
            'license_url' => 'https://creativecommons.org/licenses/by/4.0/', 'version_major' => 1, 'version_minor' => 0, 'doi_id' => $this->doi('v1')->id,
        ])->save();

        Contributor::factory()->for($version)->create([
            'given_name' => ['en' => 'Jane', 'fr_CA' => 'Jeanne'], 'family_name' => ['en' => 'Doe', 'fr_CA' => 'Biche'],
            'orcid' => 'https://orcid.org/0000-0002-1825-0097', 'is_orcid_verified' => true,
        ])->roles()->attach(ContributorRole::query()->where('context_id', $this->server->id)->where('contributor_role_identifier', ContributorRoleType::Author)->firstOrFail());
        Funder::factory()->create([
            'submission_id' => $preprint->id, 'name' => ['en' => 'Science Fund'], 'grants' => [['grantNumber' => 'A-1', 'grantName' => 'Salt', 'grantDoi' => null]],
        ]);
        Citation::factory()->for($version)->create([
            'raw_citation' => 'Bohr, N. (1913). <i>On atoms</i>.', 'type' => CitationType::JournalArticle, 'title' => 'On atoms', 'source_name' => 'Philosophical Magazine', 'source_type' => 'journal',
        ]);
        DataCitation::factory()->for($version)->create([
            'title' => 'Salt data', 'identifier' => '10.5555/data', 'identifier_type' => DataIdentifierType::Doi, 'relationship_type' => DataRelationship::Generated,
        ]);
        $this->galley($version, 'PDF')->forceFill(['doi_id' => $this->doi('pdf')->id])->save();
        Genre::query()->whereKey($this->galley($version, 'Data')->submissionFile()->firstOrFail()->genre_id)->update(['supplementary' => 1]);

        return $preprint;
    }

    private function galley(Publication $version, string $label): Galley
    {
        $file = SubmissionFile::factory()->inStage(FileStage::Galley)->create(['submission_id' => $version->submission_id]);
        $galley = Galley::create(['publication_id' => $version->id, 'label' => $label, 'locale' => 'en', 'seq' => 1, 'submission_file_id' => $file->id]);
        $file->update(['assoc_type' => $galley->getMorphClass(), 'assoc_id' => $galley->id]);

        return $galley;
    }

    /** @param array<string, mixed> $attributes */
    private function nextVersion(Submission $preprint, array $attributes): Publication
    {
        $version = $preprint->currentPublication()->sole()->replicate();
        $version->forceFill(['date_published' => '2025-03-20', ...$attributes])->save();
        $preprint->forceFill(['current_publication_id' => $version->id])->save();

        return $version;
    }

    private function doi(string $suffix): Doi
    {
        return Doi::factory()->for($this->server, 'context')->create(['doi' => "10.1234/$suffix", 'status' => DoiStatus::Unregistered]);
    }

    /** @param array<string, mixed> $settings */
    private function configure(array $settings): void
    {
        app(PluginManager::class)->settings('crossref', $this->server)->update($settings);
    }

    private function export(Submission $preprint): string
    {
        return $this->as($this->manager)->post($this->url('dois/export'), ['submissionIds' => [$preprint->id]])->assertOk()->getContent();
    }

    /** The XML in a deposit. */
    private function sent(Request $request): string
    {
        return array_find($request->data(), fn (array $part) => $part['name'] === 'mdFile')['contents'];
    }

    /** @return list<string> */
    private function values(string $xml, string $path): array
    {
        $document = XmlDocument::parse($xml) ?? $this->fail('It is no XML.');
        $document->registerNamespace('c', 'http://www.crossref.org/schema/5.5.0');
        $document->registerNamespace('rel', 'http://www.crossref.org/relations.xsd');

        return array_map(fn (\DOMNode $node) => trim((string) $node->textContent), iterator_to_array($document->query($path), false));
    }

    /** Ids and times are "#" in the file. UPDATE_FILES=1 writes it anew. */
    private function assertXmlIs(string $file, string $xml): void
    {
        $this->assertInstanceOf(DOMXPath::class, XmlDocument::parse($xml));
        $xml = preg_replace(
            ['~<doi_batch_id>[^<]+~', '~<timestamp>\d{17}~', '~(view/|download/|key=")\d+~', '~(download/#/)\d+~'],
            ['<doi_batch_id>#', '<timestamp>#', '$1#', '$1#'],
            $xml,
        );

        if (getenv('UPDATE_FILES')) {
            file_put_contents(__DIR__."/$file", $xml);
        }

        $this->assertSame(file_get_contents(__DIR__."/$file"), $xml);
    }
}
