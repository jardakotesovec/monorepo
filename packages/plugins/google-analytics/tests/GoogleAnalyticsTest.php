<?php

namespace GoogleAnalytics\Tests;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;

final class GoogleAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private Context $context;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSite();
        $this->context = Context::factory()->create(['path' => 'moss']);
    }

    public function test_nothing_happens_without_an_id(): void
    {
        $this->visit('/moss')->assertOk()->assertDontSee('google', false);
        $this->enablePlugin('google-analytics', $this->context);
        $this->visit('/moss')->assertOk()->assertDontSee('data-google-analytics')->assertDontSee('googletagmanager');
    }

    public function test_readers_are_asked_unless_the_context_decides_otherwise(): void
    {
        $this->enablePlugin('google-analytics', $this->context);
        // As 3.6 has stored it.
        DB::table('plugin_settings')->insert(['plugin_name' => 'googleanalyticsplugin', 'context_id' => $this->context->id, 'setting_name' => 'googleAnalyticsSiteId', 'setting_value' => 'G-ABC123']);
        cache()->flush();

        $this->visit('/moss')->assertOk()->assertSee('data-google-analytics="G-ABC123"', false)->assertSee('data-asks', false)->assertSee('May we count your visit?')
            // Only the script of the plugin knows the address of Google.
            ->assertDontSee('googletagmanager')->assertSee('/build/plugins/google-analytics/site.js', false);
        $this->get('/build/plugins/google-analytics/site.js')->assertOk();

        $this->enablePlugin('google-analytics', $this->context, ['consent' => 'none']);
        $this->visit('/moss')->assertSee('data-google-analytics="G-ABC123"', false)->assertDontSee('data-asks', false)->assertDontSee('May we count');
    }

    public function test_pages_with_a_key_in_the_address_are_never_counted(): void
    {
        $this->enablePlugin('google-analytics', $this->context, ['google_analytics_site_id' => 'G-ABC123']);

        foreach (['login', 'login/resetPassword/key', 'login/lostPassword'] as $page) {
            $this->assertStringNotContainsString('G-ABC123', $this->visit("/moss/$page")->getContent());
        }
    }

    public function test_who_reads_a_full_text_in_the_browser_is_counted(): void
    {
        $this->enablePlugin('google-analytics', $this->context, ['google_analytics_site_id' => 'G-ABC123']);

        $viewer = app(CurrentContext::class)->run($this->context, fn () => Blade::render('<x-slot-for name="viewer.footer" />'));

        $this->assertStringContainsString('data-google-analytics="G-ABC123"', $viewer);
    }

    private function visit(string $url): TestResponse
    {
        $this->app->forgetScopedInstances();

        return $this->get($url);
    }
}
