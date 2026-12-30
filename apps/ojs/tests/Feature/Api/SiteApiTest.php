<?php

namespace Tests\Feature\Api;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Installation\EmailTexts;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\DefaultEmailTemplate;
use Pkp\Core\Models\EmailTemplate;
use Pkp\Core\Models\Site;
use Tests\ActsAsSiteAdmin;
use Tests\ReadsAuditLog;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class SiteApiTest extends TestCase
{
    use ActsAsSiteAdmin, ReadsAuditLog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_an_administrator_changes_the_site(): void
    {
        $this->actAsSiteAdmin();
        $journal = Journal::factory()->create();

        $this->patchJson('/api/v2/site', [
            'title' => ['en' => 'Our journals'], 'contactEmail' => ['en' => 'site@example.org'], 'minPasswordLength' => 10,
            'redirectContextId' => $journal->id, 'enableBulkEmails' => [$journal->id],
        ])->assertOk()->assertJsonPath('data.title.en', 'Our journals')->assertJsonPath('data.redirectContextId', $journal->id);
        $this->patchJson('/api/v2/site', ['redirectContextId' => null])->assertOk();

        $this->getJson('/api/v2/site/countries')->assertOk()->assertJsonFragment(['code' => 'CA', 'name' => 'Canada']);
        $this->getJson('/api/v2/site')->assertOk()->assertJsonPath('data.minPasswordLength', 10)->assertJsonPath('data.redirectContextId', null);
    }

    public function test_invalid_settings_are_refused(): void
    {
        $this->actAsSiteAdmin();
        $offline = Journal::factory()->create(['enabled' => false]);

        foreach ([
            'title.en' => ['title' => ['en' => null]],
            'contactEmail.en' => ['contactEmail' => ['en' => '']],
            'minPasswordLength' => ['minPasswordLength' => 3],
            'rateLimitDecaySeconds' => ['rateLimitDecaySeconds' => 59],
            'redirectContextId' => ['redirectContextId' => $offline->id],
            'enableBulkEmails.0' => ['enableBulkEmails' => [999999]],
            'sushiPlatformId' => ['isSiteSushiPlatform' => true],
            'orcidClientSecret' => ['orcidEnabled' => true, 'orcidApiType' => 'memberSandbox', 'orcidClientId' => 'APP'],
            'uniqueSiteId' => ['uniqueSiteId' => 'x'],
        ] as $property => $input) {
            $this->patchJson('/api/v2/site', $input)->assertUnprocessable()->assertJsonValidationErrors($property);
        }
    }

    public function test_what_belongs_to_a_switch_does_not_matter_while_it_is_off(): void
    {
        $this->actAsSiteAdmin();
        Site::current()->update(['is_site_sushi_platform' => true, 'sushi_platform_id' => 'PKP']);

        $this->patchJson('/api/v2/site', ['isSiteSushiPlatform' => true, 'sushiPlatformId' => 'not valid!'])->assertJsonValidationErrors('sushiPlatformId');
        $this->patchJson('/api/v2/site', ['isSiteSushiPlatform' => true, 'sushiPlatformId' => ''])
            ->assertJsonPath('errors.sushiPlatformId.0', __('admin.settings.statistics.sushiPlatform.sushiPlatformID.required'));
        $this->patchJson('/api/v2/site', ['isSiteSushiPlatform' => false, 'sushiPlatformId' => 'not valid!'])->assertOk()->assertJsonPath('data.sushiPlatformId', 'PKP');
    }

    public function test_secrets_are_not_shown(): void
    {
        $this->actAsSiteAdmin();
        Site::current()->update(['unique_site_id' => 'the-site-id']);

        $response = $this->patchJson('/api/v2/site', [
            'orcidEnabled' => true, 'orcidApiType' => 'memberSandbox', 'orcidClientId' => 'APP-1', 'orcidClientSecret' => 'very-secret',
        ])->assertOk()->assertJsonPath('data.hasOrcidClientSecret', true);

        $this->assertStringNotContainsString('very-secret', $response->content());
        $this->assertStringNotContainsString('the-site-id', $response->content());
    }

    public function test_changes_of_security_settings_are_in_the_audit_log(): void
    {
        $this->actAsSiteAdmin();
        $this->collectAuditLog();

        $this->patchJson('/api/v2/site', ['minPasswordLength' => 9, 'rateLimitEnabled' => false, 'rateLimitMaxAttempts' => 5])->assertOk();

        // The number of attempts was 5 before.
        $this->assertAudited(AuditEvent::SecuritySettingsChanged, ['settings' => ['min_password_length', 'rate_limit_enabled']]);
    }

    public function test_the_site_has_a_logo(): void
    {
        $this->actAsSiteAdmin();
        $id = $this->post('/api/v2/site/uploads', ['file' => UploadedFile::fake()->image('logo.png', 10, 10)])->assertCreated()->json('data.id');

        $this->patchJson('/api/v2/site', ['pageHeaderTitleImage' => ['en' => ['uploadId' => $id]]])->assertOk()->assertJsonPath('data.pageHeaderTitleImage.en.name', 'logo.png');
        $this->assertCount(1, Storage::disk('public')->files('site'));
    }

    public function test_languages_are_installed_and_removed(): void
    {
        $this->actAsSiteAdmin();
        app(EmailTexts::class)->install(['en', 'fr_CA']);
        $journal = Journal::factory()->create(['supported_locales' => ['en', 'fr_CA'], 'supported_form_locales' => ['en', 'fr_CA'], 'supported_submission_locales' => ['en', 'fr_CA']]);
        $own = EmailTemplate::factory()->create(['context_id' => $journal->id, 'subject' => ['fr_CA' => 'Bonjour']]);

        $languages = collect($this->postJson('/api/v2/site/languages', ['locales' => ['de', 'lol']])->assertOk()->json('data'))->keyBy('locale');
        $this->assertSame([true, false, null], [$languages['en']['isComplete'], $languages['lol']['isComplete'], $languages['cs']['isComplete']]);
        $this->deleteJson('/api/v2/site/languages/lol')->assertNoContent();
        $this->assertSame(['en', 'fr_CA', 'de'], Site::query()->sole()->installed_locales);
        $this->assertTrue(DefaultEmailTemplate::query()->where('locale', 'de')->exists());

        $this->deleteJson('/api/v2/site/languages/fr_CA')->assertNoContent();
        $journal = $journal->fresh();
        $this->assertSame([['en'], ['en'], ['en', 'fr_CA']], [$journal->supported_locales, $journal->supported_form_locales, $journal->supported_submission_locales]);
        $this->assertFalse(DefaultEmailTemplate::query()->where('locale', 'fr_CA')->exists());
        $this->assertSame('Bonjour', $own->fresh()->subject->in('fr_CA'), 'Texts of journals stay.');

        $this->postJson('/api/v2/site/languages', ['locales' => ['xx']])->assertUnprocessable();
        $this->deleteJson('/api/v2/site/languages/fr_CA')->assertNotFound();
    }

    public function test_a_main_language_cannot_be_switched_off(): void
    {
        $this->actAsSiteAdmin();
        $journal = Journal::factory()->create(['primary_locale' => 'fr_CA']);

        $this->patchJson('/api/v2/site/languages/en', ['isEnabled' => false])->assertConflict()->assertJsonPath('code', 'language_in_use');
        $this->patchJson('/api/v2/site/languages/fr_CA', ['isEnabled' => false])->assertConflict();
        $journal->update(['primary_locale' => 'en']);
        $this->patchJson('/api/v2/site/languages/fr_CA', ['isEnabled' => false])->assertOk();
        $this->assertSame(['en'], Site::query()->sole()->supported_locales);

        $this->patchJson('/api/v2/site/languages/fr_CA', ['isPrimary' => true])->assertOk()->assertJsonPath('data.1.isPrimary', true)->assertJsonPath('data.1.isEnabled', true);
        $this->assertSame('fr_CA', Site::query()->sole()->primary_locale);
    }

    public function test_the_administration_is_for_administrators(): void
    {
        $this->actingAs($this->userWithRole(Role::Manager, Journal::factory()->create()), 'web')
            ->withSession(['auth.password_confirmed_at' => time()])->withHeader('Origin', config('app.url'));

        foreach ([
            ['GET', 'site'], ['PATCH', 'site'], ['POST', 'site/uploads'], ['GET', 'site/languages'], ['POST', 'site/languages'], ['PATCH', 'site/languages/en'],
            ['DELETE', 'site/languages/en'], ['GET', 'site/system'], ['DELETE', 'site/cache'], ['DELETE', 'site/sessions'],
            ['GET', 'site/jobs'], ['GET', 'site/countries'], ['GET', 'site/themes'], ['PUT', 'site/theme'], ['GET', 'site/sidebarBlocks'], ['GET', 'site/failedJobs'], ['DELETE', 'site/failedJobs'], ['POST', 'site/failedJobs/retry'], ['POST', 'site/failedJobs/1/retry'], ['DELETE', 'site/failedJobs/1'],
        ] as [$method, $path]) {
            $status = $this->json($method, "/api/v2/$path")->status();
            $this->assertContains($status, [403, 404], "$method $path");
        }
    }

    public function test_an_api_token_is_not_enough(): void
    {
        Sanctum::actingAs($this->userWithRole(Role::SiteAdmin, null));

        $this->getJson('/api/v2/site')->assertForbidden();
        $this->getJson('/api/v2/site/system')->assertForbidden();
    }
}
