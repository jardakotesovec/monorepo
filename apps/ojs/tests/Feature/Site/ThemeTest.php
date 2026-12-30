<?php

namespace Tests\Feature\Site;

use Illuminate\Contracts\Console\Kernel;
use PHPUnit\Framework\Attributes\TestWith;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Website\Themes;
use Tests\ActsAsSiteAdmin;
use Tests\RefreshDatabase;
use Tests\TestCase;

/** With the plugins of tests/fixtures/themes and Eidos: Storm is made from Seaside, that from Eidos, and Buoy is no theme. */
final class ThemeTest extends TestCase
{
    use ActsAsSiteAdmin, RefreshDatabase;

    private Journal $journal;

    private static string $plugins;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        $root = dirname(__DIR__, 3);
        self::$plugins = sys_get_temp_dir().'/themes-'.getmypid();
        mkdir(self::$plugins);

        foreach ([...glob("$root/tests/fixtures/themes/*"), "$root/vendor/pkp/eidos"] as $plugin) {
            symlink($plugin, self::$plugins.'/'.basename($plugin));
        }
    }

    public static function tearDownAfterClass(): void
    {
        array_map(unlink(...), glob(self::$plugins.'/*'));
        rmdir(self::$plugins);

        parent::tearDownAfterClass();
    }

    public function createApplication()
    {
        $app = require dirname(__DIR__, 3).'/bootstrap/app.php';
        $app->extend(PluginManager::class, fn () => new PluginManager($app, 'ojs', self::$plugins));
        $app->make(Kernel::class)->bootstrap();

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSite();
        $this->journal = Journal::factory()->create(['path' => 'physics', 'theme_plugin_path' => 'seaside']);
    }

    public function test_a_manager_chooses_the_theme(): void
    {
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal));
        $path = '/api/v2/journals/physics';

        $themes = collect($this->getJson("$path/themes")->assertOk()->json('data'))->pluck('isActive', 'name')->all();
        ksort($themes);
        $this->assertSame(['eidos' => false, 'seaside' => true, 'storm' => false], $themes, 'Buoy is no theme.');

        $this->putJson("$path/theme", ['name' => 'storm'])->assertOk();
        $this->assertSame('storm', $this->journal->fresh()->theme_plugin_path);

        $this->putJson("$path/theme", ['name' => 'buoy'])->assertJsonValidationErrorFor('name');
        $this->putJson("$path/theme", [])->assertJsonValidationErrorFor('name');
    }

    public function test_the_options_can_be_saved_as_they_are_offered(): void
    {
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal));
        $path = '/api/v2/journals/physics/plugins/seaside/settings';

        $values = $this->getJson($path)->assertOk()->json('data.values');
        $this->patchJson($path, $values)->assertOk();
    }

    public function test_others_cannot_choose_it(): void
    {
        $this->actingAs($this->userWithRole(Role::Assistant, $this->journal));

        $this->getJson('/api/v2/journals/physics/themes')->assertForbidden();
        $this->getJson('/api/v2/journals/physics/sidebarBlocks')->assertForbidden();
        $this->putJson('/api/v2/journals/physics/theme', ['name' => 'storm'])->assertForbidden();
    }

    public function test_an_administrator_chooses_the_theme_of_the_site(): void
    {
        $this->actAsSiteAdmin();

        $this->putJson('/api/v2/site/theme', ['name' => 'storm'])->assertOk();
        $this->assertSame('storm', Site::query()->sole()->theme_plugin_path);
        $this->assertContains(['key' => 'languagetoggleblockplugin', 'title' => __('plugins.block.languageToggle.displayName')], $this->getJson('/api/v2/site/sidebarBlocks')->assertOk()->json('data'));
    }

    public function test_a_theme_replaces_views_of_its_parent(): void
    {
        $this->get('/physics')->assertOk()
            ->assertSee('Sand and shells')
            ->assertDontSee('footer-btm')
            ->assertSee('header-desktop')
            ->assertSee('class="site-width-fixed"', false)
            ->assertSeeInOrder(['--color-', '--tide:high;'], false)
            ->assertSee('content="Fair &amp; mild"', false)
            ->assertSee('src="http://localhost/build/plugins/seaside/site.js?v=1.2.0"', false)
            ->assertSee('href="http://localhost/build/plugins/seaside/site.css?v=1.2.0"', false);
    }

    public function test_each_journal_has_its_own_theme(): void
    {
        Journal::factory()->create(['path' => 'chemistry']);

        $this->get('/physics')->assertSee('Sand and shells');
        $this->app->forgetScopedInstances();
        $this->get('/chemistry')->assertOk()->assertDontSee('Sand and shells')->assertDontSee('weather')->assertDontSee('welcome')->assertDontSee('site.css');
    }

    public function test_a_theme_can_be_made_from_one_that_is_made_from_another(): void
    {
        $this->journal->update(['theme_plugin_path' => 'storm']);

        $this->get('/physics')->assertOk()->assertSee('Sand and shells')->assertSee('weather')->assertSee('--tide:high;', false);
        $this->assertSame(['storm', 'seaside', 'eidos'], array_column(app(Themes::class)->chosen($this->journal), 'name'));
        $this->assertArrayHasKey('harbour', app(Themes::class)->of($this->journal)->menuAreas());
        $this->assertArrayHasKey('primary', app(Themes::class)->of($this->journal)->menuAreas());
    }

    public function test_a_theme_can_add_to_a_view_of_its_parent(): void
    {
        $this->journal->update(['theme_plugin_path' => 'storm']);

        $this->get('/physics')->assertOk()->assertSeeInOrder(['Wind of 60 knots', 'Sand and shells']);
    }

    public function test_a_manager_sets_the_options_of_a_theme_and_of_its_parents(): void
    {
        $this->journal->update(['theme_plugin_path' => 'storm', 'supported_locales' => ['en', 'fr_CA']]);
        $manager = $this->userWithRole(Role::Manager, $this->journal);
        $path = '/api/v2/journals/physics/plugins/storm/settings';

        $offered = $this->actingAs($manager)->getJson($path)->assertOk();
        $offered->assertJsonPath('data.values.siteWidth', 'fixed')
            ->assertJsonPath('data.values.primaryColor', '#C7E3E8')
            ->assertJsonPath('data.values.tide', 'high')
            ->assertJsonPath('data.values.header', 'default')
            ->assertJsonPath('data.values.warning.en', 'Wind of {$knots} knots');

        $this->assertSame('Primary Color', collect($offered->json('data.fields'))->firstWhere('name', 'primaryColor')['label'], 'another default changes nothing else');

        $this->patchJson($path, [
            'tide' => 'low',
            'header' => 'boxed',
            'warning' => ['en' => 'Up to {$knots} <b>knots</b>', 'fr_CA' => 'Jusqu’à {$knots} nœuds'],
            'homepageBlocks' => ['homepage-blocks.forecast', 'homepage-blocks.search'],
        ])->assertOk();
        $this->patchJson($path, ['tide' => 'none'])->assertJsonValidationErrorFor('tide');

        $this->app->forgetScopedInstances();
        $this->get('/physics/en')->assertOk()
            ->assertSee('--tide:low;', false)
            ->assertSee('header-desktop-boxed')
            ->assertSee('Up to 60 &lt;b&gt;knots', false)
            ->assertSeeInOrder(['Forecast', 'Rain, Hail', 'homepage-block-search'], false);

        $this->app->forgetScopedInstances();
        $this->get('/physics/fr_CA')->assertOk()->assertSee('Jusqu’à 60 nœuds');
    }

    public function test_a_block_of_a_theme_is_only_offered_where_the_theme_is_used(): void
    {
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal));
        $path = '/api/v2/journals/physics/plugins/seaside/settings';

        $this->assertStringNotContainsString('homepage-blocks.forecast', $this->getJson($path)->assertOk()->getContent());
    }

    public function test_a_theme_that_is_not_installed_gives_eidos_and_stays_chosen(): void
    {
        $this->journal->update(['theme_plugin_path' => 'gone']);

        $this->get('/physics')->assertOk()->assertSee('footer-btm', false)->assertDontSee('Sand and shells');
        $this->assertSame('gone', $this->journal->fresh()->theme_plugin_path);
    }

    public function test_options_are_kept_for_each_theme(): void
    {
        $plugins = app(PluginManager::class);
        $plugins->settings('seaside', $this->journal)->update(['tide' => 'low', 'header' => 'line']);

        $this->get('/physics')->assertOk()->assertSee('--tide:low;', false)->assertSee('header-desktop-line');
        $this->assertSame('default', $plugins->settings('eidos', $this->journal)->get('header'));
        $this->assertSame('fixed', $plugins->settings('seaside', $this->journal)->get('site_width'));
        $this->assertSame('full', $plugins->settings('eidos', $this->journal)->get('site_width'));
    }

    public function test_what_was_chosen_for_a_theme_goes_for_those_made_from_it_until_something_nearer_is_chosen(): void
    {
        $plugins = app(PluginManager::class);
        $plugins->settings('eidos', $this->journal)->update(['header' => 'line', 'primary_color' => '#112233', 'accent_color' => '#445566']);

        $this->assertSame('line', $plugins->settings('storm', $this->journal)->get('header'));
        $this->assertSame('#445566', $plugins->settings('storm', $this->journal)->get('accent_color'), 'before its own default');
        $this->assertSame('#112233', $plugins->settings('storm', $this->journal)->get('primary_color'), 'before the default of Seaside');

        $plugins->settings('seaside', $this->journal)->update(['header' => 'boxed']);

        $this->assertSame('boxed', $plugins->settings('storm', $this->journal)->get('header'));
        $this->assertSame('#112233', $plugins->settings('storm', $this->journal)->get('primary_color'));
    }

    #[TestWith(['default', 'primary_color'])]
    #[TestWith(['advanced', 'page_text_color'])]
    public function test_something_else_than_a_colour_gives_the_usual_one(string $mode, string $option): void
    {
        $variables = fn () => (string) app(Themes::class)->of($this->journal)->cssVariables();
        $eidos = app(PluginManager::class)->settings('eidos', $this->journal);
        $this->journal->update(['theme_plugin_path' => 'eidos']);
        $eidos->update(['color_mode' => $mode]);
        $usual = $variables();

        foreach (['url(https://example.org)', '#ffffff;}</style><script>alert(1)</script>', "#ffffff\n"] as $value) {
            $eidos->update([$option => $value]);
            $this->app->forgetScopedInstances();
            $this->assertSame($usual, $variables());
        }
    }

    public function test_plugins_fill_places_and_a_theme_can_replace_their_views(): void
    {
        $this->get('/physics')->assertSee('Buoy in the look of the seaside: A warm &lt;welcome&gt;', false)->assertDontSee('swims');

        $this->enablePlugin('buoy', $this->journal);
        $this->app->forgetScopedInstances();
        $this->get('/physics')->assertSee('Buoy in the look of the seaside: swims');

        $this->journal->update(['theme_plugin_path' => 'eidos']);
        $this->app->forgetScopedInstances();
        $this->get('/physics')->assertSee('Buoy swims')->assertDontSee('look of the seaside');
    }

    public function test_files_of_a_plugin_are_sent_from_its_directory_dist_only(): void
    {
        $this->get('/build/plugins/seaside/site.js?v=1')->assertOk()
            ->assertHeader('Content-Type', 'text/javascript; charset=utf-8')->assertHeader('X-Content-Type-Options', 'nosniff');

        foreach (['seaside/notes.txt', 'seaside/../plugin.json', 'seaside/..%2Fplugin.json', 'seaside/site%00.js', 'seaside/gone.js', 'gone/site.js', 'storm/site.js'] as $path) {
            $this->get("/build/plugins/$path")->assertNotFound();
        }
    }

    public function test_an_error_page_has_the_look_of_the_journal(): void
    {
        $this->get('/physics/nothing/here')->assertNotFound()->assertSee('Sand and shells')->assertSee(__('site.error.404.title'));
        $this->assertLessThan(15, $this->queriesFor('/physics/nothing/there'));
    }

    private function queriesFor(string $url): int
    {
        $this->app->forgetScopedInstances();

        return count($this->queriesOf(fn () => $this->get($url)));
    }
}
