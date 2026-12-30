<?php

namespace Tests\Feature\Publications;

use Illuminate\Http\Client\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\RorOrganization;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Galleys\Galley;

final class PublicationPartsApiTest extends PublicationTestCase
{
    private Publication $publication;

    protected function setUp(): void
    {
        parent::setUp();
        $this->publication = $this->submission()->currentPublication;
        $this->actAs($this->manager);
    }

    public function test_contributors(): void
    {
        $role = $this->journal->contributorRoles()->first();
        $credit = CreditRole::query()->orderBy('credit_role_id')->first();
        $ror = RorOrganization::factory()->create(['name' => ['en' => 'CERN']]);
        $url = $this->toPublication($this->publication, 'contributors');

        $id = $this->postJson($url, [
            'type' => 'person',
            'givenName' => ['en' => 'Ada'],
            'familyName' => ['en' => 'Lovelace'],
            'email' => 'ada@example.org',
            'country' => 'GB',
            'roleIds' => [$role->id],
            'creditRoles' => [['creditRoleId' => $credit->id, 'degree' => 'lead']],
            'affiliations' => [['ror' => $ror->ror], ['name' => ['en' => 'London']]],
        ])->assertCreated()
            ->assertJsonPath('data.name', 'Ada Lovelace')
            ->assertJsonPath('data.isPrimaryContact', true)
            ->assertJsonPath('data.creditRoles.0', ['creditRoleId' => $credit->id, 'name' => 'Conceptualization', 'degree' => 'lead'])
            ->assertJsonPath('data.affiliations.*.displayName', ['CERN', 'London'])
            ->assertJsonMissingPath('data.orcidAccessToken')
            ->json('data.id');

        $this->patchJson("$url/$id", ['familyName' => ['en' => null], 'givenName' => ['fr_CA' => 'Adèle'], 'affiliations' => []])->assertOk()
            ->assertJsonPath('data.givenName', ['en' => 'Ada', 'fr_CA' => 'Adèle'])
            ->assertJsonPath('data.roles.0.id', $role->id)
            ->assertJsonPath('data.affiliations', []);

        $missing = 'Please provide affiliation name in the submission primary locale.';
        $this->patchJson("$url/$id", ['affiliations' => [['name' => ['fr_CA' => 'Londres']]]])->assertJsonValidationErrors(['affiliations.0.name.en' => $missing]);
        $this->patchJson("$url/$id", ['affiliations' => [['ror' => null]]])->assertJsonValidationErrors(['affiliations.0.name' => $missing]);

        $other = $this->contributor($this->publication);
        $this->putJson("$url/order", ['contributorIds' => [$other->id, $id]])->assertNoContent();
        $this->getJson($url)->assertOk()->assertJsonPath('data.*.id', [$other->id, $id]);

        $this->deleteJson("$url/$id")->assertNoContent();
        $this->assertSame($other->id, $this->publication->fresh()->primary_contact_id);
    }

    public function test_the_type_of_a_contributor_decides_what_it_has(): void
    {
        $role = $this->journal->contributorRoles()->first();
        $url = $this->toPublication($this->publication, 'contributors');
        $this->postJson($url, ['type' => 'person', 'roleIds' => [$role->id]])->assertJsonValidationErrors(['email', 'givenName.en']);
        $this->postJson($url, ['type' => 'organization', 'roleIds' => [$role->id]])->assertJsonValidationErrors(['organizationName.en']);
        $this->postJson($url, ['type' => 'robot'])->assertJsonValidationErrors(['type', 'roleIds']);
        $this->postJson($url, ['type' => 'anonymous', 'roleIds' => [$role->id]])->assertCreated()->assertJsonPath('data.name', 'Anonymous');

        $person = $this->contributor($this->publication);
        $this->patchJson("$url/$person->id", ['type' => 'organization'])->assertJsonValidationErrors('organizationName.en');
        $this->patchJson("$url/$person->id", ['type' => 'organization', 'organizationName' => ['en' => 'CERN']])->assertOk()
            ->assertJsonPath('data.givenName', [])->assertJsonPath('data.name', 'CERN');
        $this->patchJson("$url/$person->id", ['organizationName' => null])->assertJsonValidationErrors('organizationName.en');

        $this->journal->update(['orcid_enabled' => true, 'orcid_api_type' => 'publicProduction', 'orcid_client_id' => 'APP-1', 'orcid_client_secret' => 's']);
        $verified = $this->contributor($this->publication, ['orcid' => 'https://orcid.org/0000-0002-1825-0097']);
        $this->patchJson("$url/$verified->id", ['type' => 'anonymous'])->assertJsonValidationErrors('type');
        $this->patchJson("$url/$verified->id", ['orcid' => 'https://orcid.org/0000-0001-5109-3700'])->assertJsonValidationErrors('orcid');
    }

    public function test_what_does_not_fit_the_type_is_removed_and_everything_else_is_kept(): void
    {
        $this->journal->update(['require_author_competing_interests' => true]);
        $url = $this->toPublication($this->publication, 'contributors');
        $organization = ['type' => 'organization', 'roleIds' => [$this->journal->contributorRoles()->first()->id], 'organizationName' => ['en' => 'CERN'],
            'url' => 'https://home.cern', 'biography' => ['en' => '<p>In Geneva.</p>'], 'affiliations' => [['name' => ['en' => 'Europe']]]];
        $this->postJson($url, $organization)->assertJsonValidationErrors('competingInterests.en');
        $id = $this->postJson($url, [...$organization, 'competingInterests' => ['en' => '<p>None.</p>']])->assertCreated()
            ->assertJsonPath('data.biography.en', '<p>In Geneva.</p>')->assertJsonPath('data.competingInterests.en', '<p>None.</p>')->json('data.id');

        $this->patchJson("$url/$id", ['type' => 'anonymous'])->assertOk()
            ->assertJsonPath('data.url', null)->assertJsonPath('data.biography', [])->assertJsonPath('data.affiliations', []);
    }

    public function test_a_contributor_with_a_name_in_a_language_that_the_journal_stopped_using_can_be_saved(): void
    {
        $contributor = $this->contributor($this->publication);
        $contributor->affiliations()->create(['name' => ['en' => 'Tide Institute', 'de' => 'Gezeiteninstitut']]);
        $url = $this->toPublication($this->publication, "contributors/$contributor->id");

        $this->patchJson($url, ['affiliations' => [['name' => ['en' => 'Tide Institute', 'de' => 'Institut für Gezeiten']]]])->assertOk()
            ->assertJsonPath('data.affiliations.0.name.de', 'Institut für Gezeiten');
        $this->patchJson($url, ['givenName' => ['fr_FR' => 'Zoé']])->assertJsonValidationErrors('givenName');
    }

    public function test_a_funder_can_have_a_name_in_each_language_of_the_version(): void
    {
        $this->publication->update(['copyright_holder' => ['en' => 'Tides', 'de' => 'Gezeiten']]);
        $url = $this->to($this->publication->submission, 'funders');

        $this->assertContains('de', $this->publication->fresh()->languages());
        $this->postJson($url, ['name' => ['en' => 'Sea Fund', 'de' => 'Meeresfonds']])->assertCreated()->assertJsonPath('data.name.de', 'Meeresfonds');
        $this->postJson($url, ['name' => ['fr_FR' => 'Fonds']])->assertJsonValidationErrors('name');
    }

    public function test_ids_of_other_journals_and_versions_are_refused(): void
    {
        $url = $this->toPublication($this->publication, 'contributors');
        $elsewhere = Submission::factory()->create()->currentPublication;
        $foreign = $this->contributor($elsewhere);

        $this->postJson($url, ['type' => 'anonymous', 'roleIds' => [ContributorRole::factory()->create()->id]])->assertJsonValidationErrors('roleIds.0');
        $this->putJson("$url/order", ['contributorIds' => [$foreign->id]])->assertConflict()->assertJsonPath('code', 'list_changed');
        $this->getJson("$url/$foreign->id")->assertNotFound();
        $this->patchJson("$url/$foreign->id", [])->assertNotFound();

        foreach (['citations' => Citation::class, 'dataCitations' => DataCitation::class, 'galleys' => Galley::class] as $part => $class) {
            $id = $class::factory()->for($elsewhere)->create()->id;
            $this->getJson($this->toPublication($this->publication, "$part/$id"))->assertNotFound();
            $this->deleteJson($this->toPublication($this->publication, "$part/$id"))->assertNotFound();
        }

        $funder = Funder::factory()->for($elsewhere->submission)->create();
        $this->patchJson($this->to($this->publication->submission, "funders/$funder->id"), [])->assertNotFound();
    }

    public function test_the_reference_list_keeps_what_is_known(): void
    {
        $url = $this->toPublication($this->publication, 'citations');

        $first = $this->putJson($url, ['text' => "Smith (2020). Whales. https://doi.org/10.1234/abc.\n\n  Brown   (2021). Fish.  "])->assertOk()
            ->assertJsonPath('data.*.rawCitation', ['Smith (2020). Whales. https://doi.org/10.1234/abc.', 'Brown (2021). Fish.'])
            ->assertJsonPath('data.0.doi', '10.1234/abc')
            ->assertJsonPath('data.0.processingStatus', 'identifiersExtracted')
            ->json('data');

        $this->patchJson("$url/{$first[1]['id']}", ['title' => 'Fish', 'authors' => [['familyName' => 'Brown']], 'url' => 'https://example.org/fish'])->assertOk()
            ->assertJsonPath('data.isStructured', true);

        $this->putJson($url, ['text' => "Brown (2021). Fish.\nNew one\nSmith (2020). Whales. https://doi.org/10.1234/abc."])->assertOk()
            ->assertJsonPath('data.0.id', $first[1]['id'])
            ->assertJsonPath('data.0.title', 'Fish')
            ->assertJsonPath('data.2.id', $first[0]['id'])
            ->assertJsonCount(3, 'data');

        $this->postJson($url, ['text' => "New one\nOne more"])->assertOk()->assertJsonCount(4, 'data')->assertJsonPath('data.3.rawCitation', 'One more')
            ->assertJsonPath('meta.duplicates', ['New one']);

        $ids = $this->getJson($url)->json('data.*.id');
        $this->putJson("$url/order", ['citationIds' => array_reverse($ids)])->assertNoContent();
        $this->getJson($url)->assertJsonPath('data.*.id', array_reverse($ids));

        $this->deleteJson("$url/$ids[0]")->assertNoContent();
        $this->putJson($url, ['text' => null])->assertOk()->assertJsonCount(0, 'data');
        $this->postJson($url, [])->assertJsonValidationErrors('text');
    }

    public function test_identifiers_of_references_are_kept_without_their_prefix(): void
    {
        $url = $this->toPublication($this->publication, 'citations');
        $id = $this->putJson($url, ['text' => 'Smith (2020). Whales.'])->json('data.0.id');

        foreach ([
            'doi' => ['10.1000/182', 'doi:10.1000/182', 'https://doi.org/10.1000/182'],
            'arxiv' => ['1234.123456v2', 'arxiv:1234.123456v2', 'https://arxiv.org/abs/1234.123456v2'],
            'handle' => ['20.1000/100', 'handle:20.1000/100', 'https://hdl.handle.net/20.1000/100'],
        ] as $kind => $forms) {
            foreach ($forms as $form) {
                $this->patchJson("$url/$id", [$kind => $form])->assertOk()->assertJsonPath("data.$kind", $forms[0]);
            }

            $this->patchJson("$url/$id", [$kind => 'nonsense'])->assertJsonValidationErrors([$kind => __('validator.regex')]);
            $this->patchJson("$url/$id", [$kind => null])->assertOk()->assertJsonPath("data.$kind", null);
        }

        $this->patchJson("$url/$id", ['doi' => 'doi:10.1002%2Fsim.4780'])->assertOk()->assertJsonPath('data.doi', '10.1002/sim.4780');
        $this->patchJson("$url/$id", ['rawCitation' => ''])->assertJsonValidationErrors(['rawCitation' => __('validator.required')]);
    }

    public function test_changing_lists_is_not_noted_in_the_history(): void
    {
        $this->putJson($this->toPublication($this->publication, 'citations'), ['text' => 'Smith (2020). Whales.'])->assertOk();
        $this->postJson($this->toPublication($this->publication, 'dataCitations'), ['title' => 'Counts', 'relationshipType' => 'generated'])->assertCreated();
        $this->postJson($this->to($this->publication->submission, 'funders'), ['name' => ['en' => 'Aunt Mary']])->assertCreated();
        $contributor = $this->contributor($this->publication);
        $this->patchJson($this->toPublication($this->publication, "contributors/$contributor->id"), ['email' => 'ana@example.org'])->assertOk();

        $this->assertSame(0, EventLogEntry::query()->count());
        $this->patchJson($this->toPublication($this->publication), ['primaryContactId' => $this->contributor($this->publication)->id])->assertOk();
        $this->assertSame(1, EventLogEntry::query()->count());
    }

    public function test_data_citations(): void
    {
        $url = $this->toPublication($this->publication, 'dataCitations');
        $this->postJson($url, ['title' => 'Counts'])->assertJsonValidationErrors('relationshipType');
        $this->postJson($url, ['title' => 'Counts', 'relationshipType' => 'generated', 'identifier' => 'nonsense', 'identifierType' => 'doi', 'year' => '20a4'])
            ->assertJsonValidationErrors(['year', 'identifier' => __('submission.dataCitations.identifier.invalid', ['value' => 'nonsense', 'type' => 'DOI'])]);
        $this->postJson($url, ['title' => 'Counts', 'relationshipType' => 'generated', 'identifier' => '10.5281/zenodo.1'])
            ->assertJsonValidationErrors(['identifierType' => 'This field is required when identifier is present.']);
        $this->postJson($url, ['title' => 'Counts', 'relationshipType' => 'generated', 'identifierType' => 'doi'])
            ->assertJsonValidationErrors(['identifier' => 'This field is required when identifier type is present.']);

        $id = $this->postJson($url, ['title' => 'Counts', 'relationshipType' => 'generated', 'identifier' => 'https://doi.org/10.5281/zenodo.1', 'identifierType' => 'doi', 'year' => 2020])
            ->assertCreated()->assertJsonPath('data.identifier', '10.5281/zenodo.1')->json('data.id');

        $this->patchJson("$url/$id", ['identifier' => null])->assertJsonValidationErrors(['identifier' => 'This field is required when identifier type is present.']);
        $this->patchJson("$url/$id", ['identifier' => null, 'identifierType' => null, 'year' => null])->assertOk()
            ->assertJsonPath('data.identifier', null)->assertJsonPath('data.year', null);

        $second = $this->postJson($url, ['title' => 'More', 'relationshipType' => 'analyzed'])->json('data.id');
        $this->putJson("$url/order", ['dataCitationIds' => [$second, $id]])->assertNoContent();
        $this->getJson($url)->assertJsonPath('data.*.id', [$second, $id]);
        $this->deleteJson("$url/$id")->assertNoContent();
    }

    public function test_funders(): void
    {
        $url = $this->to($this->publication->submission, 'funders');
        $ror = RorOrganization::factory()->create(['name' => ['en' => 'ERC']]);
        $this->postJson($url, ['grants' => []])->assertJsonValidationErrors('name');

        $id = $this->postJson($url, ['ror' => $ror->ror, 'grants' => [['grantNumber' => '42'], ['grantNumber' => null]]])->assertCreated()
            ->assertJsonPath('data.displayName', 'ERC')->assertJsonPath('data.grants', [['grantNumber' => '42']])->json('data.id');
        $this->patchJson("$url/$id", ['ror' => null, 'name' => ['en' => 'Aunt Mary']])->assertOk()->assertJsonPath('data.displayName', 'Aunt Mary');
        $this->patchJson("$url/$id", ['name' => ['en' => null]])->assertJsonValidationErrors('name');
        $this->patchJson("$url/$id", ['name' => ['en' => null, 'fr_CA' => 'Tante Marie']])->assertOk()->assertJsonPath('data.displayName', 'Tante Marie');

        $second = $this->postJson($url, ['name' => ['en' => 'NSF']])->json('data.id');
        $this->putJson("$url/order", ['funderIds' => [$second, $id]])->assertNoContent();
        $this->getJson($url)->assertJsonPath('data.*.id', [$second, $id]);
        $this->deleteJson("$url/$id")->assertNoContent();
    }

    public function test_numbers_of_grants_are_looked_up_if_the_journal_wants_it(): void
    {
        config(['pkp.sandbox' => false]);
        $url = $this->to($this->publication->submission, 'funders');
        [$nsf, $other] = [RorOrganization::factory()->create(['ror' => 'https://ror.org/021nxhr62']), RorOrganization::factory()->create()];
        $body = fn (RorOrganization $funder, ?string ...$numbers) => ['ror' => $funder->ror, 'grants' => array_map(fn (?string $number) => ['grantName' => 'Whales', 'grantNumber' => $number], $numbers)];

        Http::fake(['zenodo.org/*' => fn (Request $request) => Http::response(['hits' => ['hits' => [['number' => '42'], ['number' => '421']]]], $request['q'] === 'down' ? 503 : 200)]);
        $this->postJson($url, $body($nsf, '1'))->assertCreated();
        Http::assertNothingSent();

        $this->publication->submission->context->update(['funder_grant_validation' => true]);
        $this->postJson($url, $body($nsf, '42', null, '7'))
            ->assertJsonMissingValidationErrors('grants.0.grantNumber')
            ->assertJsonValidationErrors(['grants.2.grantNumber' => __('submission.funders.grantNumberInvalid')]);
        $this->postJson($url, $body($nsf, '42', 'down'))->assertCreated();
        $this->postJson($url, $body($other, '7'))->assertCreated();
        $this->postJson($url, ['name' => ['en' => 'Aunt Mary'], 'grants' => [['grantNumber' => '7']]])->assertCreated();
    }

    public function test_galleys(): void
    {
        $url = $this->toPublication($this->publication, 'galleys');
        $this->postJson($url, ['label' => 'PDF', 'locale' => 'de', 'urlPath' => '12', 'remoteUrl' => 'javascript:alert(1)'])
            ->assertJsonValidationErrors(['locale', 'urlPath' => __('publication.urlPath.numberInvalid'), 'remoteUrl']);
        $this->postJson($url, ['label' => 'PDF', 'locale' => 'en', 'urlPath' => 'a--b'])->assertJsonValidationErrors(['urlPath' => __('validator.alpha_dash_period')]);

        $id = $this->postJson($url, ['label' => 'PDF', 'locale' => 'en', 'urlPath' => 'pdf'])->assertCreated()
            ->assertJsonPath('data.file', null)->json('data.id');
        $this->postJson($url, ['label' => 'PDF', 'locale' => 'en', 'urlPath' => 'pdf'])->assertJsonValidationErrors(['urlPath' => __('publication.urlPath.duplicate')]);

        $upload = $this->postJson("$this->url/uploads", ['file' => UploadedFile::fake()->create('a.pdf', 5)])->json('data.id');
        $this->postJson($this->to($this->publication->submission, 'files'), ['uploadId' => $upload, 'fileStage' => 'galley', 'galleyId' => $id])->assertCreated();
        $fileId = $this->getJson("$url/$id")->assertOk()->assertJsonPath('data.file.name.en', 'a.pdf')->json('data.file.id');

        $link = $this->postJson($url, ['label' => 'HTML', 'locale' => 'fr_CA', 'remoteUrl' => 'https://example.org/a.html'])->assertCreated()->json('data.id');
        $this->putJson("$url/order", ['galleyIds' => [$link, $id]])->assertNoContent();
        $this->getJson($url)->assertJsonPath('data.*.label', ['HTML', 'PDF']);

        // The file is there again when the galley is no link any more.
        $this->patchJson("$url/$id", ['remoteUrl' => 'https://example.org/a.pdf'])->assertOk();
        $this->assertNull(Galley::findOrFail($id)->mimetype());
        $this->patchJson("$url/$id", ['remoteUrl' => null])->assertOk()->assertJsonPath('data.file.id', $fileId);

        // Whoever uploads a file wants it to be read.
        $this->patchJson("$url/$id", ['remoteUrl' => 'https://example.org/a.pdf'])->assertOk();
        $upload = $this->postJson("$this->url/uploads", ['file' => UploadedFile::fake()->create('b.pdf', 5)])->json('data.id');
        $this->postJson($this->to($this->publication->submission, 'files'), ['uploadId' => $upload, 'fileStage' => 'galley', 'galleyId' => $id])->assertCreated();
        $this->getJson("$url/$id")->assertJsonPath('data.remoteUrl', null)->assertJsonPath('data.file.name.en', 'b.pdf');
        $this->deleteJson("$url/$link")->assertNoContent();
    }

    public function test_jats(): void
    {
        $url = $this->toPublication($this->publication, 'jats');
        $upload = fn (string $name, string $content) => $this->postJson("$this->url/uploads", ['file' => UploadedFile::fake()->createWithContent($name, $content)])->json('data.id');
        $this->getJson($url)->assertOk()->assertJsonPath('data', null);
        $this->deleteJson($url)->assertNotFound();
        $this->putJson($url, ['uploadId' => $upload('a.txt', 'Hello')])->assertJsonValidationErrors('uploadId');

        $first = $this->putJson($url, ['uploadId' => $upload('a.xml', '<?xml version="1.0"?><article/>')])->assertSuccessful()->json('data.id');
        $this->putJson($url, ['uploadId' => $upload('b.xml', '<?xml version="1.0"?><article></article>')])->assertOk()
            ->assertJsonPath('data.id', $first)->assertJsonPath('data.name.en', 'b.xml');

        $this->actAs($this->author($this->publication->submission));
        $this->getJson($url)->assertOk();
        $this->putJson($url, ['uploadId' => 1])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $this->actAs($this->manager);
        // What readers have stays.
        $this->publication->update(['status' => PublicationStatus::Published]);
        $this->putJson($url, ['uploadId' => $upload('c.xml', '<?xml version="1.0"?><article/>')])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
        $this->postJson($this->to($this->publication->submission, "files/$first/revisions"), ['uploadId' => $upload('c.xml', '<?xml version="1.0"?><article/>')])->assertForbidden();
        $this->publication->update(['status' => PublicationStatus::Queued]);
        $this->deleteJson($url)->assertNoContent();
    }

    public function test_authors_work_on_the_parts_until_the_version_is_online(): void
    {
        $author = $this->author($this->publication->submission);
        $this->publication->update(['status' => PublicationStatus::Scheduled]);

        foreach ([$author, $this->author($this->publication->submission, canEdit: false)] as $user) {
            $this->actAs($user);
            $this->getJson($this->toPublication($this->publication, 'contributors'))->assertOk();
            $this->postJson($this->toPublication($this->publication, 'contributors'), [])->assertForbidden();
            $this->putJson($this->toPublication($this->publication, 'citations'), ['text' => 'x'])->assertForbidden();
            $this->postJson($this->toPublication($this->publication, 'dataCitations'), [])->assertForbidden();
            $this->postJson($this->to($this->publication->submission, 'funders'), [])->assertForbidden();
            $this->postJson($this->toPublication($this->publication, 'galleys'), [])->assertForbidden();
        }

        $this->publication->update(['status' => PublicationStatus::Queued]);
        $this->actAs($author);
        $this->putJson($this->toPublication($this->publication, 'citations'), ['text' => 'x'])->assertOk();
        $this->postJson($this->toPublication($this->publication, 'galleys'), [])->assertForbidden();
    }

    public function test_lists_take_the_same_queries_however_long_they_are(): void
    {
        $count = fn (string $part) => count($this->queriesOf(fn () => $this->getJson($this->toPublication($this->publication, $part))->assertOk()));

        foreach (['contributors' => Contributor::class, 'citations' => Citation::class, 'dataCitations' => DataCitation::class, 'galleys' => Galley::class] as $part => $class) {
            $class::factory()->count(2)->for($this->publication)->create();
            $count($part);
            $few = $count($part);
            $class::factory()->count(5)->for($this->publication)->create();
            $this->assertSame($few, $count($part), $part);
        }
    }

    public function test_lookups(): void
    {
        $published = $this->submission(['keywords' => ['en' => [['name' => 'Whales', 'source' => 'MeSH', 'identifier' => 'D1'], ['name' => 'Fish']]]]);
        $published->currentPublication->update(['status' => PublicationStatus::Published]);
        $this->submission(['keywords' => ['en' => [['name' => 'White whale, secret']]]]);

        $this->actAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson("$this->url/termSuggestions?vocabulary=keywords&locale=en&search=whale")->assertOk()
            ->assertJsonPath('data', [['name' => 'Whales', 'source' => 'MeSH', 'identifier' => 'D1']]);
        $this->getJson("$this->url/termSuggestions?vocabulary=reviewingInterests")->assertJsonValidationErrors('vocabulary');
        $this->getJson("$this->url/contributorOptions")->assertOk()->assertJsonCount(14, 'data.creditRoles')->assertJsonPath('data.roles.0.type', 'author');
        $this->getJson("$this->url/dataCitationOptions")->assertOk()->assertJsonPath('data.relationshipTypes.0', 'supporting');
    }

    public function test_organisations_of_the_registry(): void
    {
        RorOrganization::factory()->create(['name' => ['en' => 'University of Oslo']]);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.ror.org/v2/organizations/01ggx4157' => Http::response(['id' => 'https://ror.org/01ggx4157', 'status' => 'active', 'names' => [
                ['value' => 'CERN', 'lang' => null, 'types' => ['acronym']],
                ['value' => 'European Organization for Nuclear Research', 'lang' => 'en', 'types' => ['ror_display', 'label']],
                ['value' => 'Organisation européenne pour la recherche nucléaire', 'lang' => 'fr', 'types' => ['label']],
            ]]),
            '*' => Http::response(status: 404),
        ]);
        $url = "$this->url/rorOrganizations";

        $this->getJson("$url?search=oslo")->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.displayName', 'University of Oslo');
        $this->postJson($url, ['ror' => 'https://ror.org/01ggx4157'])->assertSuccessful()
            ->assertJsonPath('data.displayName', 'European Organization for Nuclear Research');
        $this->postJson($url, ['ror' => 'https://ror.org/01ggx4157'])->assertSuccessful();
        Http::assertSentCount(1);
        $this->getJson("$url?search=".urlencode('nucléaire recherche'))->assertJsonCount(1, 'data');
        $this->postJson($url, ['ror' => 'https://ror.org/05ek4tb53'])->assertJsonValidationErrors('ror');
        $this->postJson($url, ['ror' => 'https://evil.example/x'])->assertJsonValidationErrors('ror');
    }

    public function test_strangers_are_refused(): void
    {
        $this->actAs(User::factory()->create()->fresh());

        foreach (['', 'contributors', 'citations', 'dataCitations', 'galleys', 'jats', 'publishing'] as $part) {
            $this->getJson($this->toPublication($this->publication, $part))->assertForbidden();
        }
        $this->getJson($this->to($this->publication->submission, 'funders'))->assertForbidden();
    }
}
