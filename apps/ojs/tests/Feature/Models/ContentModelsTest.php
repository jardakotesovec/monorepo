<?php

namespace Tests\Feature\Models;

use Pkp\Core\Enums\CitationProcessingStatus;
use Pkp\Core\Enums\CitationType;
use Pkp\Core\Enums\ContributorRoleType;
use Pkp\Core\Enums\ContributorType;
use Pkp\Core\Enums\CreditDegree;
use Pkp\Core\Enums\DataIdentifierType;
use Pkp\Core\Enums\DataRelationship;
use Pkp\Core\Enums\VocabularyType;
use Pkp\Core\Models\Affiliation;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Citation;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ContributorRole;
use Pkp\Core\Models\CreditRole;
use Pkp\Core\Models\DataCitation;
use Pkp\Core\Models\Funder;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\RorOrganization;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\VocabularyEntry;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class ContentModelsTest extends TestCase
{
    use RefreshDatabase;

    public function test_contributor_casts_and_fields(): void
    {
        $contributor = Contributor::factory()->create([
            'biography' => ['en' => '<p>Bio</p><script>x</script>'],
            'competing_interests' => ['en' => '<p>None</p>'],
            'orcid' => 'https://orcid.org/0000-0002-1825-0097',
            'is_orcid_verified' => true,
        ])->fresh();

        $this->assertSame(ContributorType::Person, $contributor->contributor_type);
        $this->assertTrue($contributor->include_in_browse);
        $this->assertSame('<p>Bio</p>', $contributor->biography->in('en'));
        $this->assertTrue($contributor->is_orcid_verified);
        $this->assertDatabaseHas('author_settings', ['author_id' => $contributor->id, 'setting_name' => 'competingInterests', 'locale' => 'en']);
    }

    public function test_name_of_a_contributor_depends_on_type_and_language(): void
    {
        $person = Contributor::factory()->make([
            'given_name' => ['en' => 'Anna', 'fr_CA' => 'Anne'],
            'family_name' => ['en' => 'Smith'],
            'preferred_public_name' => ['fr_CA' => 'A. Smith'],
        ]);

        $this->assertSame('Anna Smith', $person->name());
        $this->assertSame('A. Smith', $person->name('fr_CA'));
        $this->assertSame('Anna Smith', $person->name('de'));
        $this->assertSame('CERN', Contributor::factory()->organization()->make(['organization_name' => ['en' => 'CERN']])->name('de'));
        $this->assertSame('Anonymous', Contributor::factory()->anonymous()->make()->name());
    }

    public function test_new_items_go_to_the_end_of_their_list(): void
    {
        $publication = Publication::factory()->create();
        $other = Citation::factory()->create();
        Citation::factory()->for($publication)->count(3)->create();
        Citation::factory()->for($publication)->create(['seq' => 9]);

        $this->assertSame([1, 2, 3, 9], $publication->citations()->pluck('seq')->all());
        $this->assertSame(1, $other->seq);
        $this->assertEquals([1, 2], Contributor::factory()->for($publication)->count(2)->create()->pluck('seq')->all());
    }

    public function test_the_two_kinds_of_roles_do_not_disturb_each_other(): void
    {
        $contributor = Contributor::factory()->create();
        $roles = ContributorRole::factory()->count(2)->create();
        $credit = CreditRole::factory()->count(2)->create();

        $contributor->roles()->sync($roles);
        $contributor->creditRoles()->sync([$credit[0]->id => ['credit_degree' => CreditDegree::Lead], $credit[1]->id => []]);

        $contributor->refresh();
        $this->assertSame([CreditDegree::Lead, null], $contributor->creditRoles->map(fn ($role) => $role->credit->credit_degree)->all());
        $this->assertSame(ContributorRoleType::Author, $contributor->roles[0]->contributor_role_identifier);

        $contributor->creditRoles()->sync([$credit[0]->id => ['credit_degree' => CreditDegree::Equal]]);
        $this->assertSame(CreditDegree::Equal, $contributor->creditRoles()->sole()->credit->credit_degree);
        $this->assertCount(2, $contributor->roles()->get());

        $contributor->creditRoles()->detach();
        $this->assertCount(2, $contributor->roles()->get());
        $this->assertCount(1, $roles[0]->contributors);

        $contributor->roles()->sync([]);
        $this->assertDatabaseCount('credit_contributor_roles', 0);
    }

    public function test_affiliation_takes_its_name_from_the_registry_when_it_has_a_ror(): void
    {
        $organization = RorOrganization::factory()->create([
            'display_locale' => 'no_lang_code',
            'name' => ['no_lang_code' => 'Oslo', 'fr' => 'Université', 'no' => 'Universitetet'],
        ]);
        $affiliation = Affiliation::factory()->create(['ror' => $organization->ror, 'name' => null])->fresh();

        $this->assertSame('Université', $affiliation->displayName('fr_CA'));
        $this->assertSame('Universitetet', $affiliation->displayName('nb_NO'));
        $this->assertSame('Oslo', $affiliation->displayName('en'));
        $this->assertSame('Typed', Affiliation::factory()->create(['name' => ['en' => 'Typed']])->displayName('fr_CA'));
        $this->assertSame('https://ror.org/0abcdef12', Affiliation::factory()->create(['ror' => 'https://ror.org/0abcdef12', 'name' => null])->displayName());
        $this->assertTrue($organization->affiliations()->sole()->is($affiliation));
    }

    public function test_registry_is_searched_by_all_words(): void
    {
        $found = RorOrganization::factory()->create(['name' => ['en' => 'University of 100% Science']]);
        RorOrganization::factory()->create(['name' => ['en' => 'University of Arts']]);
        RorOrganization::factory()->create(['name' => ['en' => 'Science University'], 'is_active' => false]);

        $this->assertTrue(RorOrganization::query()->active()->search(' science  UNIVERSITY')->sole()->is($found));
        $this->assertTrue(RorOrganization::query()->search('100%')->sole()->is($found));
    }

    public function test_citation_knows_whether_it_is_structured(): void
    {
        $citation = Citation::factory()->create(['title' => 'A title', 'type' => CitationType::JournalArticle, 'publication_date' => '2020-02-29'])->fresh();

        $this->assertFalse($citation->is_structured);
        $this->assertSame(CitationProcessingStatus::NotProcessed, $citation->processing_status);
        $this->assertSame(CitationType::JournalArticle, $citation->type);
        $this->assertSame('2020-02-29', $citation->publication_date->format('Y-m-d'));

        $citation->update(['doi' => '10.1234/abc', 'authors' => [['givenName' => 'Ana', 'familyName' => 'Silva']], 'processing_status' => CitationProcessingStatus::Queued]);

        $citation = $citation->fresh();
        $this->assertTrue($citation->is_structured);
        $this->assertSame('Silva', $citation->authors[0]['familyName']);
        $this->assertSame(CitationProcessingStatus::Queued, $citation->processing_status);
    }

    public function test_data_citations_and_funders(): void
    {
        $publication = Publication::factory()->create();
        DataCitation::factory()->for($publication)->create(['identifier' => '10.5061/dryad.1', 'identifier_type' => DataIdentifierType::Doi, 'year' => 2021]);

        $dataCitation = $publication->dataCitations()->sole();
        $this->assertSame(DataRelationship::Supporting, $dataCitation->relationship_type);
        $this->assertSame(DataIdentifierType::Doi, $dataCitation->identifier_type);
        $this->assertSame(2021, $dataCitation->year);
        $this->assertSame([], $dataCitation->authors);

        $submission = Submission::factory()->create();
        Funder::factory()->for($submission)->create(['grants' => [['grantNumber' => 'A1']]]);
        $this->assertSame([['grantNumber' => 'A1']], $submission->funders()->sole()->grants);
        $this->assertTrue($submission->funders()->sole()->submission->is($submission));
    }

    public function test_lists_of_objects_are_validated_by_property(): void
    {
        $rules = Funder::field('grants')->validationRules(['en']);

        $this->assertTrue(validator(['grants' => [['grantNumber' => 'A1', 'grantDoi' => '10.1234/x']]], $rules)->passes());
        $this->assertSame(['grants.0.grantDoi'], validator(['grants' => [['grantDoi' => 'nonsense']]], $rules)->errors()->keys());
        $this->assertSame(['grants.0'], validator(['grants' => ['text']], $rules)->errors()->keys());
        $this->assertTrue(validator(['authors' => [['orcid' => 'https://orcid.org/0000-0002-1825-0098']]], Citation::field('authors')->validationRules(['en']))->fails());
    }

    public function test_publication_relations(): void
    {
        $publication = Publication::factory()->create();
        $contributor = Contributor::factory()->for($publication)->create();
        $category = Category::factory()->create();

        $publication->update(['primary_contact_id' => $contributor->id]);
        $publication->categories()->sync([$category->id]);

        $this->assertTrue($publication->primaryContact->is($contributor));
        $this->assertTrue($publication->contributors->sole()->is($contributor));
        $this->assertTrue($category->publications()->sole()->is($publication));

        $role = ContributorRole::factory()->create();
        $this->assertTrue($role->context->contributorRoles->sole()->is($role));
    }

    public function test_vocabulary_belongs_to_its_publication(): void
    {
        $entry = VocabularyEntry::factory()->create();

        $this->assertSame(VocabularyType::Keywords, $entry->vocabulary->symbolic);
        $this->assertInstanceOf(Publication::class, $entry->vocabulary->owner);
        $this->assertTrue($entry->vocabulary->owner->vocabularies->sole()->entries->sole()->is($entry));
    }
}
