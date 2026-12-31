<?php

namespace Pkp\Core\Tests\Installation;

use Pkp\Core\Actions\Site\InstallSite;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\DefaultEmailTemplate;
use Pkp\Core\Models\InstalledVersion;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\User;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

final class InstallSiteTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_the_site_with_its_administrator(): void
    {
        $site = $this->install();

        $this->assertSame(['en', 'fr_CA'], $site->locales());
        $this->assertSame('admin@example.org', $site->contact_email->in('en'));
        $this->assertNotEmpty($site->unique_site_id);

        $admin = User::query()->sole();
        $this->assertTrue($admin->isSiteAdmin());
        $this->assertTrue(password_verify('long-password', $admin->password));

        $this->assertSame('4.0.0.0', InstalledVersion::current()?->number());
    }

    public function test_the_site_gets_the_user_menu_only(): void
    {
        $this->install();

        $menu = NavigationMenu::query()->with('assignments.item')->sole();
        $this->assertSame('user', $menu->area_name);
        $this->assertCount(3, $menu->entries());
        $this->assertCount(4, $menu->entries($menu->entries()[2]));
    }

    public function test_emails_are_installed_in_every_language_that_has_them(): void
    {
        $this->install();

        $this->assertSame(count(require database_path('data/email_templates.php')), DefaultEmailTemplate::query()->where('locale', 'en')->count());
        $french = DefaultEmailTemplate::query()->where('locale', 'fr_CA')->get();
        $this->assertNotEmpty($french);
        $this->assertEmpty($french->filter(fn ($email) => str_contains($email->body, '{$journalName}')));
        // Managers read the name in their language, also where nobody has translated the text. Then it has neither part.
        $this->assertEmpty($french->filter(fn ($email) => blank($email->name) || blank($email->subject) !== blank($email->body)));
    }

    public function test_it_does_not_install_twice(): void
    {
        $this->install();
        $this->expectException(StateConflict::class);
        $this->install();
    }

    private function install()
    {
        return app(InstallSite::class)->handle('en', ['fr_CA'], 'admin', 'admin@example.org', 'long-password');
    }
}
