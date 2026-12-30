<?php

namespace Tests\Feature\Plugins;

use Example\ExampleContract;
use Example\ExampleEvent;
use Example\ExampleImplementation;
use Example\ExamplePlugin;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Support\CurrentContext;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class PluginTest extends TestCase
{
    use RefreshDatabase;

    private Journal $with;

    private Journal $without;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        $this->app->instance(PluginManager::class, $manager = new PluginManager($this->app, 'ojs', base_path('tests/fixtures/plugins')));
        $this->app->forgetInstance(Extensions::class);
        $manager->registerProviders();

        ExamplePlugin::$heard = [];
        $this->createSite();
        [$this->with, $this->without] = Journal::factory()->count(2)->create();
        $this->enablePlugin('example', $this->with);
    }

    public function test_a_plugin_is_active_only_where_it_is_enabled(): void
    {
        $manager = app(PluginManager::class);

        $this->assertTrue($manager->isActive('example', $this->with));
        $this->assertFalse($manager->isActive('example', $this->without));
        $this->assertFalse($manager->isActive('example'), 'there is no current journal');
        $this->assertFalse($manager->isActive('unknown', $this->with));
    }

    public function test_events_and_contracts_follow_the_current_journal(): void
    {
        $current = app(CurrentContext::class);
        app(PluginManager::class)->settings('example', $this->with)->update(['limit' => 7]);

        $current->run($this->without, fn () => event(new ExampleEvent('ignored')));
        $current->run($this->with, fn () => event(new ExampleEvent('heard')));

        $this->assertSame(['heard 7'], ExamplePlugin::$heard);
        $this->assertSame([], $current->run($this->without, fn () => app(Extensions::class)->all(ExampleContract::class)));
        $this->assertContainsOnlyInstancesOf(
            ExampleImplementation::class,
            $current->run($this->with, fn () => app(Extensions::class)->all(ExampleContract::class)),
        );
    }

    public function test_fields_of_a_plugin_work_like_those_of_the_model(): void
    {
        foreach ([[$this->with, true], [$this->without, false]] as [$journal, $active]) {
            Sanctum::actingAs($this->userWithRole(Role::Manager, $journal));
            $url = "/api/v2/journals/$journal->path/categories";
            $input = ['path' => 'physics', 'title' => ['en' => 'Physics'], 'exampleCode' => 'P1'];

            if ($active) {
                $this->postJson($url, $input)->assertCreated()->assertJsonPath('data.exampleCode', 'P1');
                $this->postJson($url, [...$input, 'path' => 'x', 'exampleCode' => 'much too long'])->assertJsonValidationErrors('exampleCode');
            } else {
                $this->postJson($url, $input)->assertJsonValidationErrors('exampleCode');
            }
        }
    }

    public function test_routes_exist_only_where_the_plugin_is_active(): void
    {
        $this->getJson("/api/v2/journals/{$this->with->path}/plugins/example/hello")->assertOk()->assertJson(['journal' => $this->with->path]);
        $this->getJson("/api/v2/journals/{$this->without->path}/plugins/example/hello")->assertNotFound();
    }

    public function test_settings_have_types_and_defaults(): void
    {
        $settings = app(PluginManager::class)->settings('example', $this->with);

        $this->assertSame(5, $settings->get('limit'));
        $settings->update(['limit' => '12', 'greeting' => ['en' => 'Hello']]);
        $this->assertSame(12, $settings->get('limit'));
        $this->assertSame('Hello', $settings->get('greeting')->in('en'));
        $this->assertTrue($settings->isEnabled());
    }

    public function test_a_secret_that_cannot_be_read_any_more_can_be_entered_again(): void
    {
        $settings = app(PluginManager::class)->settings('example', $this->with);
        $settings->update(['api_key' => 'secret']);
        DB::table('plugin_settings')->where('setting_name', 'apiKey')->update(['setting_value' => 'made with another key']);
        Exceptions::fake();

        $this->app->forgetScopedInstances();
        $this->assertNull(app(PluginManager::class)->settings('example', $this->with)->get('api_key'));
        Exceptions::assertReported(DecryptException::class);
    }

    public function test_recurring_work_is_done_for_each_journal_that_has_the_plugin(): void
    {
        $event = array_find(app(Schedule::class)->events(), fn (Event $event) => $event->description === 'example:greet');
        $this->assertSame('0 0 * * *', $event?->expression);

        $event->run($this->app);

        $this->assertSame(["{$this->with->path} 5"], ExamplePlugin::$heard);
    }

    public function test_a_broken_plugin_is_reported_and_left_out(): void
    {
        $this->assertArrayHasKey('broken', app(PluginManager::class)->failures());
        $this->assertNull(app(PluginManager::class)->find('broken'));
    }

    public function test_an_error_while_a_plugin_boots_stops_only_this_plugin(): void
    {
        $manager = app(PluginManager::class);
        $this->enablePlugin('unbootable', $this->with);

        $this->assertStringContainsString('NoSuchController', $manager->failures()['unbootable']);
        $this->assertFalse($manager->isActive('unbootable', $this->with));
        $this->assertTrue($manager->isActive('example', $this->with));
    }

    public function test_the_application_starts_with_a_plugin_that_does_not_boot(): void
    {
        $app = require base_path('bootstrap/app.php');
        $app->extend(PluginManager::class, fn () => new PluginManager($app, 'ojs', base_path('tests/fixtures/plugins')));
        $app->make(Kernel::class)->bootstrap();

        $this->assertTrue($app->isBooted());
        $this->assertArrayHasKey('unbootable', $app->make(PluginManager::class)->failures());
        $this->assertTrue($app->make(PluginManager::class)->works('example'));
    }
}
