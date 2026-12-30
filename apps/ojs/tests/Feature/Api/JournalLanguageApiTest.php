<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class JournalLanguageApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Storage::fake('local');
        Storage::fake('public');
        $this->journal = app(CreateContext::class)->handle([
            'path' => 'physics', 'name' => ['en' => 'Physics Letters'], 'contact_name' => 'Ada', 'contact_email' => 'ada@example.org',
        ], null);
        $this->url = '/api/v2/journals/physics/languages';
        Sanctum::actingAs($this->userWithRole(Role::Manager, $this->journal));
    }

    public function test_it_lists_what_each_language_is_used_for(): void
    {
        $this->getJson($this->url)->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0', [
                'locale' => 'en', 'name' => 'English', 'nativeName' => 'English', 'isInstalled' => true,
                'isOnWebsite' => true, 'isInForms' => true, 'isOfferedForSubmissions' => true, 'isForSubmissions' => true, 'isForSubmissionMetadata' => true,
                'isPrimary' => true, 'isSubmissionDefault' => true, 'can' => ['restore' => false],
            ])
            ->assertJsonPath('data.1.name', 'French (Canada)')
            ->assertJsonPath('data.1.isInForms', false)
            ->assertJsonPath('data.1.isOfferedForSubmissions', false);
    }

    public function test_it_lists_the_languages_that_can_be_added(): void
    {
        $this->postJson($this->url, ['locales' => ['de']])->assertOk();

        $locales = $this->getJson("$this->url/available")->assertOk()
            ->assertJsonFragment(['locale' => 'cs', 'name' => 'Czech', 'nativeName' => 'Čeština'])
            ->json('data.*.locale');
        $this->assertContains('fr_CA', $locales);
        $this->assertNotContains('en', $locales);
        $this->assertNotContains('de', $locales);

        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));
        $this->getJson("$this->url/available")->assertForbidden();
    }

    public function test_everybody_who_is_signed_in_gets_the_names_of_the_countries(): void
    {
        Sanctum::actingAs($this->userWithRole(Role::Author, $this->journal));

        $this->getJson('/api/v2/journals/physics/countries')->assertOk()->assertJsonFragment(['code' => 'CZ', 'name' => 'Czechia']);
    }

    public function test_a_new_form_language_brings_the_missing_default_texts(): void
    {
        $this->journal->patch(['submission_checklist' => ['fr_CA' => 'La liste'], 'privacy_statement' => ['fr_CA' => null]])->save();
        $section = $this->journal->sections()->sole();
        $section->patch(['title' => ['en' => 'Letters', 'fr_CA' => null]])->save();
        $genre = $this->journal->genres()->first();
        $genre->patch(['name' => ['fr_CA' => null]])->save();

        $this->patchJson("$this->url/fr_CA", ['isInForms' => true])->assertOk()->assertJsonPath('data.1.isInForms', true);

        $journal = $this->journal->fresh();
        $this->assertSame('La liste', $journal->submission_checklist->in('fr_CA'));
        $this->assertNotEmpty($journal->privacy_statement->in('fr_CA'));
        $this->assertNotEmpty($genre->fresh()->name->in('fr_CA'));
        $this->assertNull($section->fresh()->title->in('fr_CA'), 'A name of its own has no translation here.');
    }

    public function test_a_new_main_language_brings_the_default_texts_and_names(): void
    {
        $journal = app(CreateContext::class)->handle([
            'path' => 'letters', 'name' => ['en' => 'Letters'], 'contact_name' => 'Ada', 'contact_email' => 'ada@example.org', 'supported_locales' => ['en'],
        ], null);
        Sanctum::actingAs($this->userWithRole(Role::Manager, $journal));
        $role = $journal->userGroups()->first();
        $this->assertNull($role->name->in('fr_CA'));

        $this->patchJson('/api/v2/journals/letters/languages/fr_CA', ['isPrimary' => true])->assertOk()->assertJsonPath('data.0.isInForms', true);

        $this->assertNotEmpty($role->fresh()->name->in('fr_CA'));
        $this->assertNotEmpty($journal->reviewerRecommendations()->first()->title->in('fr_CA'));
        $this->assertNotEmpty($journal->fresh()->privacy_statement->in('fr_CA'));
    }

    public function test_submissions_can_be_in_any_language(): void
    {
        $this->postJson($this->url, ['locales' => ['de', 'eu']])->assertOk()->assertJsonCount(4, 'data');
        $this->postJson($this->url, ['locales' => ['not a language']])->assertUnprocessable();

        $list = $this->patchJson("$this->url/de", ['isForSubmissions' => true])->assertOk()->json('data');
        $german = collect($list)->firstWhere('locale', 'de');
        $this->assertTrue($german['isForSubmissionMetadata'], 'The metadata come with it.');

        $this->patchJson("$this->url/de", ['isForSubmissionMetadata' => false])->assertOk();
        $this->assertSame(['en'], $this->journal->fresh()->supported_submission_locales);

        $this->deleteJson("$this->url/de")->assertNoContent();
        $this->getJson($this->url)->assertJsonCount(3, 'data');
        $this->patchJson("$this->url/de", ['isInForms' => true])->assertUnprocessable()->assertJsonValidationErrors('isInForms');
        $this->patchJson("$this->url/de", ['isPrimary' => true])->assertUnprocessable();
    }

    public function test_the_main_languages_cannot_be_switched_off(): void
    {
        foreach (['isOnWebsite', 'isInForms', 'isForSubmissions', 'isForSubmissionMetadata'] as $use) {
            $this->patchJson("$this->url/en", [$use => false])->assertConflict()->assertJsonPath('code', 'language_in_use');
        }
        $this->deleteJson("$this->url/en")->assertConflict();
        $this->patchJson("$this->url/en", ['isPrimary' => false])->assertUnprocessable();

        $this->patchJson("$this->url/fr_CA", ['isPrimary' => true, 'isSubmissionDefault' => true])->assertOk()
            ->assertJsonPath('data.0.locale', 'fr_CA')
            ->assertJsonPath('data.0.isInForms', true)
            ->assertJsonPath('data.0.isForSubmissions', true);
        $this->patchJson("$this->url/en", ['isInForms' => false, 'isForSubmissions' => false])->assertOk();

        $journal = $this->journal->fresh();
        $this->assertSame(['fr_CA', 'fr_CA'], [$journal->primary_locale, $journal->supported_default_submission_locale]);
        $this->assertSame(['fr_CA'], $journal->supported_form_locales);
    }

    public function test_an_administrator_restores_the_default_texts(): void
    {
        $this->journal->patch(['begin_submission_help' => ['en' => 'Changed']])->save();
        $this->postJson("$this->url/en/restore")->assertForbidden();

        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));
        // The second is not used in the forms.
        $this->getJson($this->url)->assertJsonPath('data.*.can.restore', [true, false]);
        $this->postJson("$this->url/en/restore")->assertOk();
        $this->postJson("$this->url/de/restore")->assertNotFound();

        $this->assertStringContainsString('Physics Letters', $this->journal->fresh()->begin_submission_help->in('en'));
    }

    public function test_only_who_may_change_settings_changes_languages(): void
    {
        Sanctum::actingAs($this->userWithRole(Role::SectionEditor, $this->journal));

        $this->getJson($this->url)->assertForbidden();
        $this->postJson($this->url, ['locales' => ['de']])->assertForbidden();
        $this->patchJson("$this->url/en", ['isInForms' => true])->assertForbidden();
        $this->deleteJson("$this->url/en")->assertForbidden();
    }
}
