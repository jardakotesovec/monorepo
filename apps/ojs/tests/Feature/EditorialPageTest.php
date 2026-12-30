<?php

namespace Tests\Feature;

use Pkp\Core\Enums\Role;
use Pkp\Core\Http\Middleware\SetLocale;
use Pkp\Core\Models\Context as Journal;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class EditorialPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->withoutVite();
    }

    public function test_guests_are_asked_to_sign_in(): void
    {
        $journal = Journal::factory()->create();

        $this->get(url("$journal->path/dashboard"))
            ->assertRedirect(route('context.login', $journal));
    }

    public function test_every_editorial_address_leads_to_the_same_page(): void
    {
        $journal = Journal::factory()->create();
        $this->actingAs($this->userWithRole(Role::Manager, $journal));

        foreach (['dashboard', 'dashboard/editorial', 'workflow/access/12', 'management/settings/website'] as $page) {
            $this->get(url("$journal->path/$page"))
                ->assertOk()
                ->assertViewIs('editorial')
                ->assertSee('id="editorial-config"', false);
        }

        $this->get(url("$journal->path/somethingElse/12"))->assertNotFound();
    }

    public function test_the_page_carries_what_the_browser_needs_to_start(): void
    {
        $journal = Journal::factory()->create();
        $this->actingAs($this->userWithRole(Role::Manager, $journal));

        $config = $this->get(url("$journal->path/dashboard"))->viewData('config');

        $this->assertSame("http://localhost/api/v2/journals/$journal->path", $config['apiUrl']);
        $this->assertSame('http://localhost', $config['siteUrl']);
        $this->assertSame('http://localhost/api/v2/journals', $config['contextsApiUrl']);
        $this->assertSame("http://localhost/$journal->path", $config['languageUrl']);
        $this->assertNotEmpty($config['csrfToken']);
    }

    public function test_the_tab_has_the_icon_of_the_journal(): void
    {
        $journal = Journal::factory()->create(['favicon' => ['en' => ['uploadName' => 'favicon_en.png']]]);
        $this->actingAs($this->userWithRole(Role::Manager, $journal));

        $this->get(url("$journal->path/dashboard"))->assertSee("journals/$journal->id/favicon_en.png", false);
    }

    public function test_the_address_of_the_journal_is_without_the_language(): void
    {
        $journal = Journal::factory()->create(['supported_locales' => ['en', 'fr_CA']]);
        $this->actingAs($this->userWithRole(Role::Manager, $journal));

        $response = $this->get("http://localhost/$journal->path/fr_CA/dashboard")->assertOk()->assertSee('lang="fr-CA"', false);

        $this->assertSame("http://localhost/$journal->path", $response->viewData('config')['languageUrl']);
        $this->assertSame("http://localhost/$journal->path/fr_CA", $response->viewData('config')['baseUrl']);
    }

    public function test_the_administration_is_only_for_administrators(): void
    {
        $journal = Journal::factory()->create();

        $this->get('http://localhost/index/admin')->assertRedirect(route('site.login'));
        $this->actingAs($this->userWithRole(Role::Manager, $journal))->get('http://localhost/index/admin/settings')->assertForbidden();
    }

    public function test_the_administration_belongs_to_no_journal(): void
    {
        $this->actingAs($this->userWithRole(Role::SiteAdmin, null));
        foreach (['admin', 'admin/contexts', 'admin/settings'] as $page) {
            $config = $this->get("http://localhost/index/$page")->assertOk()->assertViewIs('editorial')->viewData('config');
            $this->assertSame('http://localhost/api/v2/site', $config['apiUrl']);
            $this->assertSame('http://localhost/index', $config['baseUrl']);
        }
    }

    public function test_the_administration_can_change_its_language(): void
    {
        $this->actingAs($this->userWithRole(Role::SiteAdmin, null));

        $this->get('http://localhost/index/fr_CA/admin/settings?a=1')->assertRedirect('http://localhost/index/admin/settings?a=1')
            ->assertPlainCookie(SetLocale::COOKIE, 'fr_CA');
        $this->withUnencryptedCookie(SetLocale::COOKIE, 'fr_CA')->get('http://localhost/index/admin/settings')->assertOk()->assertSee('lang="fr-CA"', false);
    }

    public function test_the_old_address_of_the_wizard_leads_to_the_journal(): void
    {
        $journal = Journal::factory()->create();
        $this->actingAs($this->userWithRole(Role::SiteAdmin, null));

        $this->get("http://localhost/index/admin/wizard/$journal->id")->assertRedirect(url("$journal->path/management/settings/wizard"));
        $this->get('http://localhost/index/admin/wizard/99999')->assertNotFound();
    }

    public function test_the_name_of_a_journal_cannot_add_code_to_the_page(): void
    {
        $journal = Journal::factory()->create(['name' => ['en' => '</title><script>alert(1)</script>']]);
        $this->actingAs($this->userWithRole(Role::Manager, $journal));

        $this->get(url("$journal->path/dashboard"))->assertOk()->assertDontSee('<script>alert(1)', false);
    }
}
