<?php

namespace DefaultTheme\Tests;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Pkp\Core\Http\Resources\PluginSettingsResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\NavigationMenuItemAssignment;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\RefreshDatabase;
use Pkp\Core\Testing\TestCase;
use Pkp\Core\Website\Themes;

/** The theme that docs/refactor/themes.md shows to those who port one of version 3. */
final class ChildThemeTest extends TestCase
{
    use RefreshDatabase;

    private Context $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSite();
        $this->context = Context::factory()->create(['path' => 'moss', 'theme_plugin_path' => 'harbour']);
    }

    protected function examplePlugins(): array
    {
        return [__DIR__.'/fixtures/themes'];
    }

    public function test_it_has_the_pages_of_the_default_theme_with_its_own_changes(): void
    {
        $menu = NavigationMenu::factory()->for($this->context)->create(['area_name' => 'footer']);
        $item = NavigationMenuItem::factory()->for($this->context)->create(['path' => 'moorings', 'title' => ['en' => 'Moorings']]);
        NavigationMenuItemAssignment::factory()->create(['navigation_menu_id' => $menu->id, 'navigation_menu_item_id' => $item->id]);
        app(PluginManager::class)->settings('harbour', $this->context)->update(['opening_hours' => ['en' => 'From <8> to 5']]);

        $this->get('/moss')->assertOk()
            ->assertSee('pkp_structure_head')
            ->assertSee('--base-colour:#0B3C49;', false)
            ->assertSeeInOrder(['harbour_menu', 'Moorings', 'From &lt;8&gt; to 5'], false)
            ->assertDontSee('pkp_brand_footer')
            ->assertSee('/build/plugins/harbour/site.css?v=1.0.0', false);
        $this->get('/build/plugins/harbour/site.css')->assertOk();
    }

    /** With `@include('default::…')`, whether all applications have the view or each its own. */
    public function test_it_can_add_to_a_view_of_the_default_theme(): void
    {
        foreach (['components.footer.index', 'components.context-home'] as $view) {
            $this->assertTrue(View::exists("default::$view"), $view);
        }
    }

    public function test_it_offers_what_the_default_theme_offers(): void
    {
        $theme = app(Themes::class)->of($this->context);

        $this->assertSame(['harbour', 'default'], array_column($theme->chain, 'name'));
        $this->assertSame(['primary', 'user', 'footer'], array_keys($theme->menuAreas()));
        $this->assertSame('notoSans', $theme->option('typography'));
    }

    public function test_all_pages_have_its_look(): void
    {
        foreach (['/about', '/about/contact', '/announcement', '/login', '/user/register', '/search', '/nothing/here'] as $page) {
            $this->app->forgetScopedInstances();
            $this->assertStringContainsString('harbour', $this->get("/moss$page")->getContent(), $page);
        }
    }

    /** Version 3 stored the options of the parent with the parent, also if a child was chosen. */
    public function test_what_was_chosen_for_the_default_theme_goes_for_it_until_something_else_is_chosen(): void
    {
        $plugins = app(PluginManager::class);
        $plugins->settings('default', $this->context)->update(['base_colour' => '#5B3A8C', 'typography' => 'lora']);

        $this->assertSame('#5B3A8C', $this->option('base_colour'));
        $this->assertSame('lora', $this->option('typography'));

        $plugins->settings('harbour', $this->context)->update(['base_colour' => '#112233']);

        $this->assertSame('#112233', $this->option('base_colour'));
        $this->assertSame('lora', $this->option('typography'));
        $this->assertSame('#5B3A8C', $plugins->settings('default', $this->context)->get('base_colour'));
    }

    /** The form stores every option, not only what somebody has changed. */
    public function test_what_is_stored_and_the_usual_value_of_the_default_theme_is_no_choice(): void
    {
        app(PluginManager::class)->settings('default', $this->context)->update(['base_colour' => '#1E6292']);

        $this->assertSame('#0B3C49', $this->option('base_colour'));
    }

    public function test_an_option_that_it_takes_away_is_not_offered_and_what_was_chosen_is_not_used(): void
    {
        $plugins = app(PluginManager::class);
        $plugins->settings('default', $this->context)->update(['use_homepage_image_as_header' => true]);
        $form = (new PluginSettingsResource($plugins->settings('harbour', $this->context)))->toArray(new Request);

        $this->assertFalse($this->option('use_homepage_image_as_header'));
        $this->assertContains('openingHours', $form['fields']->pluck('name'));
        $this->assertNotContains('useHomepageImageAsHeader', $form['fields']->pluck('name'));
    }

    private function option(string $name): mixed
    {
        $this->app->forgetScopedInstances();

        return app(Themes::class)->of($this->context)->option($name);
    }
}
