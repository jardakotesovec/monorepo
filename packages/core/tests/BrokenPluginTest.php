<?php

namespace Pkp\Core\Tests;

use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Route;
use Pkp\Core\Actions\Contexts\CreateContext;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Testing\HasPublishedWork;
use Pkp\Core\Testing\TestCase;
use RuntimeException;

/** Plugins of others with mistakes that keep them from working. The rest of the application goes on without them. */
final class BrokenPluginTest extends TestCase
{
    use HasPublishedWork;

    /** @var list<string> paths of the contexts for which a task has worked */
    public static array $done = [];

    private string $directory;

    private PluginManager $plugins;

    protected function setUp(): void
    {
        parent::setUp();
        $this->directory = sys_get_temp_dir().'/pkp-broken-'.uniqid();
        Exceptions::fake();
    }

    protected function tearDown(): void
    {
        new Filesystem()->deleteDirectory($this->directory);
        parent::tearDown();
    }

    public function test_pages_stay_and_the_list_says_which_plugins_are_broken(): void
    {
        $this->load('SyntaxError', 'public function boot(: void {}');
        $this->load('NoSettings', 'public static function settings(): array { throw new \RuntimeException("in the settings"); }');

        $this->asGuest()->get('/moss/en')->assertOk();
        $list = $this->actingAs($this->manager)->getJson($this->apiOf($this->context, 'plugins'))->assertOk()->json('data');

        $this->assertSame(['nosettings' => true, 'syntaxerror' => true], array_intersect_key(array_column($list, 'isBroken', 'name'), ['nosettings' => 1, 'syntaxerror' => 1]));
        $this->assertFalse($this->plugins->isActive('nosettings', $this->context));
        $this->artisan('plugin:list', ['name' => 'nosettings'])->expectsOutputToContain('in the settings')->assertFailed();
    }

    public function test_routes_that_fail_do_not_take_the_next_ones_with_them(): void
    {
        $this->load('BrokenRoutes', '', ['routes/api.php' => '<?php Route::prefix("deeper")->group(fn () => throw new RuntimeException("in the routes"));']);

        $this->assertSame('in the routes', $this->plugins->failures()['brokenroutes']);
        $this->assertSame('after', Route::get('after', fn () => null)->uri());
    }

    public function test_a_task_that_fails_in_one_context_is_done_in_the_others(): void
    {
        $fern = app(CreateContext::class)->handle([
            'path' => 'fern', 'name' => ['en' => 'Fern'], 'acronym' => ['en' => 'F'], 'contact_name' => 'Office', 'contact_email' => 'office@example.org', 'enabled' => true,
        ], null);
        $this->context->update(['enabled' => true]);
        $this->load('BrokenTask', 'public function boot(): void { $this->repeat("work", "daily", function ($context) {
            $context->path === "moss" ? throw new \RuntimeException("in the task") : \Pkp\Core\Tests\BrokenPluginTest::$done[] = $context->path;
        }); }');
        self::$done = [];

        try {
            array_find(app(Schedule::class)->events(), fn (Event $event) => $event->description === 'brokentask:work')?->run($this->app);
            $this->fail('Nobody would hear of it.');
        } catch (RuntimeException $exception) {
            $this->assertSame('in the task', $exception->getMessage());
        }

        $this->assertSame([$fern->path], self::$done);
    }

    /** @param array<string, string> $files besides the provider */
    private function load(string $namespace, string $body, array $files = []): void
    {
        $name = strtolower($namespace);
        $files += [
            'plugin.json' => json_encode([
                'name' => $name, 'apps' => ['ojs', 'omp', 'ops'], 'title' => $name, 'version' => '1.0.0', 'namespace' => $namespace, 'provider' => 'ThePlugin', 'enabledByDefault' => true,
            ]),
            'src/ThePlugin.php' => "<?php namespace $namespace; final class ThePlugin extends \\Pkp\\Core\\Plugins\\Plugin { $body }",
        ];

        foreach ($files as $path => $contents) {
            new Filesystem()->ensureDirectoryExists(dirname("$this->directory/$name/$path"));
            new Filesystem()->put("$this->directory/$name/$path", $contents);
        }

        $this->app->instance(PluginManager::class, $this->plugins = PluginManager::ofInstallation($this->app, $this->directory));
        $this->app->forgetInstance(Extensions::class);
        $this->plugins->registerProviders();
    }
}
