<?php

namespace Tests\Feature;

use App\Identifiers\KindsOfServers;
use App\Publications\PreprintFacts;
use InvalidArgumentException;
use Pkp\Core\Dois\DoiAssigner;
use Pkp\Core\Dois\DoiItems;
use Pkp\Core\Dois\DoiProblem;
use Pkp\Core\Identifiers\IdentifiedKind;
use Pkp\Core\Models\Doi;
use Pkp\Core\Models\Genre;
use Pkp\Core\Models\Publication;
use Pkp\Core\Publications\WorkFile;
use Pkp\Core\Publications\WorkFiles;
use Pkp\Core\Publications\WorkMetadata;
use Pkp\Galleys\Galley;
use Tests\TestCase;

/** DOIs of preprints and their galleys, and what others are told about a preprint. */
final class DoiTest extends TestCase
{
    private Galley $galley;

    protected function setUp(): void
    {
        parent::setUp();
        $this->server->update(['enable_dois' => true, 'doi_prefix' => '10.1234', 'enabled_doi_types' => ['publication', 'representation'], 'doi_creation_time' => 'neverCreationTime']);
        $this->as($this->manager);
        $this->galley = Galley::findOrFail($this->addGalley());
    }

    /** The symbols of version 3: a server goes on with the patterns that it has. */
    public function test_every_kind_has_its_pattern(): void
    {
        $this->server->update([
            'acronym' => ['en' => 'M P!'], 'doi_suffix_type' => 'customPattern',
            'doi_publication_suffix_pattern' => '%j.%a.v%b', 'doi_representation_suffix_pattern' => '%j.%a.%b.g%g',
        ]);

        $this->assertSame([], $this->assignDois());

        $version = $this->publication();
        $this->assertSame("10.1234/mp.{$this->submission->id}.v$version->id", $version->doi->doi);
        $this->assertSame("10.1234/mp.{$this->submission->id}.$version->id.g{$this->galley->id}", $this->galley->refresh()->doi->doi);
    }

    public function test_a_symbol_that_has_no_value_is_reported(): void
    {
        $this->server->update(['doi_suffix_type' => 'customPattern', 'doi_publication_suffix_pattern' => '%g', 'doi_representation_suffix_pattern' => '%x']);
        $this->assertSame(['value_missing', 'value_missing'], $this->assignDois());

        $this->patchJson($this->toPublication("galleys/{$this->galley->id}"), ['publisherId' => 'pdf-1'])->assertOk();
        $this->assertSame(['value_missing'], $this->assignDois());
        $this->assertSame('10.1234/pdf-1', $this->galley->refresh()->doi->doi);
        $this->patchJson($this->toPublication("galleys/{$this->addGalley('HTML', 'Moss.html')}"), ['publisherId' => 'pdf-1'])->assertJsonValidationErrors('publisherId');
    }

    /** Of a server that uses them. The form asks the version. */
    public function test_the_version_says_whether_galleys_have_publisher_ids(): void
    {
        $this->getJson($this->toPublication())->assertOk()->assertJsonPath('data.requirements.galleyPublisherId', false);
        $this->server->update(['enable_publisher_id' => ['galley']]);
        $this->getJson($this->toPublication())->assertOk()->assertJsonPath('data.requirements.galleyPublisherId', true)->assertJsonPath('data.requirements.publisherId', false);
    }

    public function test_a_server_that_wants_dois_at_once_gets_them_with_what_is_added(): void
    {
        $this->server->update(['doi_creation_time' => 'immediateCreationTime']);

        $this->assertNotNull(Galley::findOrFail($this->addGalley('HTML', 'Moss.html'))->doi_id);
    }

    public function test_the_list_works_without_an_agency(): void
    {
        $this->assignDois();
        $this->getJson($this->url('dois'))->assertOk()->assertJsonPath('data.types', ['publication', 'representation'])->assertJsonPath('data.registrationAgency', null);
        $this->getJson($this->url('dois/submissions'))->assertOk()
            ->assertJsonPath('data.0.versions.0.dois.*.type', ['publication', 'representation'])->assertJsonPath('data.0.versions.0.dois.1.label', 'PDF');
        $this->getJson($this->url("dois/submissions?search={$this->galley->refresh()->doi->doi}"))->assertOk()->assertJsonCount(1, 'data');
        $this->postJson($this->url('dois/depositAll'))->assertConflict();
        $this->as($this->editor)->getJson($this->url('dois/submissions'))->assertForbidden();
    }

    public function test_the_list_can_be_limited_to_what_is_online_or_not(): void
    {
        $online = fn (string $filter) => $this->getJson($this->url("dois/submissions?filter=$filter"))->assertOk()->json('data.*.id');

        $this->assertSame([[], [$this->submission->id]], [$online('published'), $online('unpublished')]);
        $this->postJson($this->toPublication('publish'))->assertOk();
        $this->assertSame([[$this->submission->id], []], [$online('published'), $online('unpublished')]);
    }

    public function test_versions_share_their_dois_unless_the_server_wants_one_for_each(): void
    {
        $this->server->update(['doi_versioning' => false]);
        $this->assignDois();
        $this->postJson($this->toPublication('publish'))->assertOk();
        $this->assignDois($this->newVersion());
        $this->assertSame(2, Doi::query()->count());

        $this->server->update(['doi_versioning' => true]);
        $version = $this->newVersion();
        $this->assertNull($version->doi_id);
        $this->assignDois($version);
        $this->assertSame(4, Doi::query()->count());
    }

    public function test_dois_lead_to_the_version_of_the_preprint_and_its_galleys_or_to_the_preprint(): void
    {
        $address = KindsOfServers::address(...);
        $preprint = url()->forAnyLanguage(fn () => url("moss/preprint/view/{$this->submission->id}"));

        $version = "$preprint/version/{$this->publication()->id}";
        $this->assertSame([$version, "$version/{$this->galley->id}"], [$address($this->publication()), $address($this->galley)]);

        $this->server->update(['doi_versioning' => false]);
        $this->assertSame([$preprint, "$preprint/{$this->galley->id}"], [$address($this->publication()), $address($this->galley->fresh())]);
    }

    /** A type that is only in types() can be chosen in the settings, and then nothing ever gets a DOI. */
    public function test_every_type_is_in_the_list_of_a_preprint(): void
    {
        $items = app(DoiItems::class);

        $this->assertEqualsCanonicalizing(array_keys($items->types()), array_column($items->of($this->publication()), 'type'));
    }

    public function test_what_no_kind_names_is_refused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        IdentifiedKind::of(new Genre, $this->server);
    }

    public function test_what_others_are_told_about_a_preprint(): void
    {
        $facts = app(PreprintFacts::class);
        $files = app(WorkFiles::class)->of($this->publication()->load(app(WorkFiles::class)->relations()));

        $this->assertSame('Moss Preprints', $facts->of($this->publication()->load($facts->relations()))->container);
        $this->assertSame([['PDF', 'en', true]], array_map(fn (WorkFile $file) => [$file->label, $file->language, $file->isOpen], $files));
        $this->assertSame([url("moss/preprint/download/{$this->submission->id}/{$this->galley->id}")], array_column($files, 'address'));
    }

    public function test_what_formats_of_harvesters_and_citations_tell_about_a_preprint(): void
    {
        $metadata = new WorkMetadata($this->publication()->load(WorkMetadata::relations()));

        $this->assertSame('Moss Preprints', $metadata->contextName());
        $this->assertSame([[], ['application/pdf']], [$metadata->issns(), $metadata->formats()->all()]);
        $this->assertSame(url("moss/en/preprint/view/{$this->submission->id}"), $metadata->address());
        $this->assertNull($metadata->predecessor());
    }

    /** @return list<string> what could not get one */
    private function assignDois(?Publication $version = null): array
    {
        return array_map(fn (DoiProblem $problem) => $problem->code, app(DoiAssigner::class)->assignTo($version ?? $this->publication(), null));
    }

    private function newVersion(): Publication
    {
        return Publication::findOrFail($this->postJson($this->toPublication('versions'), ['versionStage' => 'authorOriginal', 'isMinor' => false])->assertCreated()->json('data.id'));
    }
}
