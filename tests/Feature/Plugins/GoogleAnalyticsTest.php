<?php

namespace Tests\Feature\Plugins;

use App\Enums\Role;
use App\Plugins\PluginManager;
use App\Plugins\PluginSettings;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Site\PageTestCase;

final class GoogleAnalyticsTest extends PageTestCase
{
    public function test_nothing_happens_without_an_id(): void
    {
        $this->visit('/physics')->assertOk()->assertDontSee('google', false);
        $this->settings()->setEnabled(true);
        $this->visit('/physics')->assertOk()->assertDontSee('data-google-analytics')->assertDontSee('googletagmanager');
    }

    public function test_readers_are_asked_unless_the_journal_decides_otherwise(): void
    {
        $this->settings()->setEnabled(true);
        // As 3.6 has stored it.
        DB::table('plugin_settings')->insert(['plugin_name' => 'googleanalyticsplugin', 'context_id' => $this->journal->id, 'setting_name' => 'googleAnalyticsSiteId', 'setting_value' => 'G-ABC123']);
        cache()->flush();

        $this->visit('/physics')->assertOk()->assertSee('data-google-analytics="G-ABC123"', false)->assertSee('data-asks', false)->assertSee('May we count your visit?')
            // Only the script of the plugin knows the address of Google.
            ->assertDontSee('googletagmanager')->assertSee('/build/plugins/google-analytics/site.js', false);

        $this->settings()->update(['consent' => 'none']);
        $this->visit('/physics')->assertSee('data-google-analytics="G-ABC123"', false)->assertDontSee('data-asks', false)->assertDontSee('May we count');
    }

    public function test_pages_with_a_key_in_the_address_are_never_counted(): void
    {
        $this->settings()->setEnabled(true);
        $this->settings()->update(['google_analytics_site_id' => 'G-ABC123']);

        foreach (['login', 'login/resetPassword/key', 'login/lostPassword'] as $page) {
            $this->assertStringNotContainsString('G-ABC123', $this->visit("/physics/$page")->getContent());
        }
    }

    public function test_an_id_cannot_be_code(): void
    {
        $this->settings()->setEnabled(true);
        $url = '/api/v2/journals/physics/plugins/google-analytics/settings';
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal));

        $this->patchJson($url, ['googleAnalyticsSiteId' => "G-1');alert(1)//"])->assertUnprocessable();
        $this->patchJson($url, ['googleAnalyticsSiteId' => 'G-ABC123', 'consent' => 'none'])->assertOk();
        $this->patchJson($url, ['consent' => 'sometimes'])->assertUnprocessable();
    }

    private function settings(): PluginSettings
    {
        return app(PluginManager::class)->settings('google-analytics', $this->journal);
    }
}
