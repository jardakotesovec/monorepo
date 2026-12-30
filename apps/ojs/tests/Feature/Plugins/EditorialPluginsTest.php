<?php

namespace Tests\Feature\Plugins;

use Illuminate\Support\Facades\File;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class EditorialPluginsTest extends TestCase
{
    use RefreshDatabase;

    private string $directory;

    private Journal $journal;

    protected function setUp(): void
    {
        parent::setUp();

        $this->directory = storage_path('framework/testing/editorial-plugins');
        $this->plugin('scripted', ['scripts' => ['dist/editorial.js'], 'styles' => ['dist/editorial.css']]);
        $this->plugin('silent');
        symlink(base_path('vendor/pkp/eidos'), "$this->directory/eidos"); // no page without a theme
        $this->app->instance(PluginManager::class, $manager = new PluginManager($this->app, 'ojs', $this->directory));
        $manager->registerProviders();

        $this->createSite();
        $this->withoutVite();
        $this->journal = Journal::factory()->create(['supported_locales' => ['en', 'fr_CA'], 'primary_locale' => 'en']);
        $this->actingAs($this->userWithRole(Role::Manager, $this->journal));
    }

    protected function tearDown(): void
    {
        unlink("$this->directory/eidos");
        File::deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_the_page_names_the_scripts_of_plugins_that_are_on(): void
    {
        $this->assertSame([], $this->plugins('en'));

        $this->enablePlugin('scripted', $this->journal);
        $this->enablePlugin('silent', $this->journal);
        [$plugin] = $plugins = $this->plugins('en');

        $this->assertCount(1, $plugins, 'a plugin without scripts is not mentioned');
        $this->assertSame('scripted', $plugin['name']);
        $this->assertStringEndsWith('/build/plugins/scripted/editorial.css?v=1.0.0', $plugin['styles'][0]);
        $this->get($plugin['scripts'][0])->assertOk()->assertHeader('Content-Type', 'text/javascript; charset=utf-8');
    }

    public function test_the_administration_of_the_site_has_only_plugins_for_the_whole_site(): void
    {
        $this->plugin('journals', ['scripts' => ['dist/editorial.js'], 'enabledByDefault' => true]);
        $this->plugin('ubiquitous', ['scripts' => ['dist/editorial.js'], 'enabledByDefault' => true, 'siteWide' => true]);
        $this->app->instance(PluginManager::class, $manager = new PluginManager($this->app, 'ojs', $this->directory));
        $manager->registerProviders();
        $this->actingAs($this->userWithRole(Role::SiteAdmin, null));

        $this->assertSame(['ubiquitous'], array_column($this->get('/index/admin')->assertOk()->viewData('config')['plugins'], 'name'));
        $this->assertEqualsCanonicalizing(['journals', 'ubiquitous'], array_column($this->plugins('en'), 'name'));
    }

    public function test_messages_come_in_the_language_of_the_page(): void
    {
        $this->enablePlugin('scripted', $this->journal);

        $this->assertSame([
            'plugins.scripted.both' => 'Les deux',
            'plugins.scripted.english' => 'Only English',
            'common.save' => __('common.save', locale: 'fr_CA'),
        ], $this->plugins('fr_CA')[0]['messages']);
    }

    /**
     * @return list<array<string, mixed>>
     *
     * @phpstan-impure
     */
    private function plugins(string $locale): array
    {
        return $this->get("http://localhost/{$this->journal->path}/$locale/dashboard")->assertOk()->viewData('config')['plugins'];
    }

    /** @param array<string, mixed> $manifest */
    private function plugin(string $name, array $manifest = []): void
    {
        $class = ucfirst($name);
        $path = "$this->directory/$name";
        $header = "msgid \"\"\nmsgstr \"Content-Type: text/plain; charset=UTF-8\\n\"\n\n";

        foreach ([
            'plugin.json' => json_encode(['name' => $name, 'apps' => ['ojs'], 'title' => $class, 'version' => '1.0.0', 'namespace' => "$class\\", 'provider' => "{$class}Plugin", ...$manifest]),
            "src/{$class}Plugin.php" => "<?php\n\nnamespace $class;\n\nfinal class {$class}Plugin extends \\Pkp\\Core\\Plugins\\Plugin {}\n",
            'lang/en/locale.po' => "{$header}msgid \"plugins.$name.both\"\nmsgstr \"Both\"\n\nmsgid \"plugins.$name.english\"\nmsgstr \"Only English\"\n",
            'lang/fr_CA/locale.po' => "{$header}msgid \"plugins.$name.both\"\nmsgstr \"Les deux\"\n",
            'dist/editorial.js' => 'pkp.registry;',
            'dist/editorial.messages.json' => '["common.save"]',
        ] as $file => $content) {
            File::ensureDirectoryExists(dirname("$path/$file"));
            File::put("$path/$file", $content);
        }
    }
}
