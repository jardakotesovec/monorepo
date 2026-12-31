<?php

namespace Tests\Feature\Plugins;

use Everywhere\EverywherePlugin;
use Laravel\Sanctum\Sanctum;
use Pkp\Core\Enums\Role;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginManager;
use Pkp\Core\Support\CurrentContext;
use Tests\RefreshDatabase;
use Tests\TestCase;

final class PluginApiTest extends TestCase
{
    use RefreshDatabase;

    private Journal $journal;

    private PluginManager $plugins;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.debug' => false]);
        $this->app->instance(PluginManager::class, $this->plugins = new PluginManager($this->app, 'ojs', base_path('tests/fixtures/plugins')));
        $this->app->forgetInstance(Extensions::class);
        $this->plugins->registerProviders();

        $this->createSite();
        $this->journal = Journal::factory()->create();
        $this->url = "/api/v2/journals/{$this->journal->path}/plugins";
    }

    public function test_a_manager_sees_the_plugins_of_the_journal(): void
    {
        $this->actAs(Role::Manager);

        $this->getJson($this->url)->assertOk()->assertJson(['data' => [[
            'name' => 'example', 'title' => 'Example', 'version' => '1.0.0', 'isEnabled' => false, 'isSiteWide' => false,
            'isBroken' => false, 'can' => ['update' => true, 'manageSettings' => false],
        ], ['name' => 'unbootable', 'isBroken' => true]], 'meta' => ['unreadable' => ['broken']]])->assertJsonCount(2, 'data');
    }

    public function test_an_administrator_also_sees_those_of_the_site_but_changes_them_there(): void
    {
        $this->actingAs($this->userWithRole(Role::SiteAdmin, null), 'web')->withHeader('Origin', config('app.url'));

        $this->getJson($this->url)->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.1.name', 'everywhere')
            ->assertJsonPath('data.1.can.update', false);
        $this->patchJson("$this->url/everywhere", ['isEnabled' => true])->assertForbidden();
        $this->patchJson('/api/v2/site/plugins/everywhere', ['isEnabled' => true])->assertStatus(423);

        $this->withSession(['auth.password_confirmed_at' => time()]);
        $this->getJson('/api/v2/site/plugins')->assertOk()->assertJsonCount(1, 'data');
        $this->patchJson('/api/v2/site/plugins/everywhere', ['isEnabled' => true])->assertOk()->assertJsonPath('data.can.manageSettings', true);
        $this->patchJson('/api/v2/site/plugins/everywhere/settings', ['account' => 'X'])->assertOk()->assertJsonPath('data.values.account', 'X');
        $this->patchJson('/api/v2/site/plugins/example', ['isEnabled' => true])->assertForbidden();
        $this->assertTrue($this->plugins->isActive('everywhere', $this->journal));
        // A journal reads what was set for the site.
        $this->assertSame('X', $this->plugins->settings('everywhere', $this->journal)->get('account'));
        $plugin = $this->plugins->provider('everywhere');
        $this->assertInstanceOf(EverywherePlugin::class, $plugin);
        $this->assertSame('X', app(CurrentContext::class)->run($this->journal, $plugin->account(...)));
    }

    public function test_it_is_switched_on_for_one_journal(): void
    {
        $other = Journal::factory()->create();
        $this->actAs(Role::Manager);

        $this->patchJson("$this->url/example", ['isEnabled' => true])->assertOk()
            ->assertJsonPath('data.isEnabled', true)
            ->assertJsonPath('data.can.manageSettings', true);
        $this->assertTrue($this->plugins->isActive('example', $this->journal));
        $this->assertFalse($this->plugins->isActive('example', $other));

        $this->patchJson("$this->url/example", ['isEnabled' => false])->assertOk();
        $this->assertFalse($this->plugins->isActive('example', $this->journal));
        $this->patchJson("$this->url/example", [])->assertJsonValidationErrors('isEnabled');
        $this->patchJson("$this->url/unknown", ['isEnabled' => true])->assertNotFound();
        $this->patchJson("/api/v2/journals/$other->path/plugins/example", ['isEnabled' => true])->assertForbidden();
    }

    public function test_the_settings_say_how_to_ask_for_them(): void
    {
        $this->actAs(Role::Manager);
        $this->getJson("$this->url/example/settings")->assertForbidden();
        $settings = $this->plugins->settings('example', $this->journal);
        $settings->setEnabled(true);
        $settings->update(['api_key' => 'secret', 'last_run' => 'today']);

        $response = $this->getJson("$this->url/example/settings")->assertOk()
            ->assertJsonPath('data.values', ['greeting' => [], 'limit' => 5, 'size' => null, 'places' => []])
            ->assertDontSee('secret');

        $fields = array_column($response->json('data.fields'), null, 'name');
        $this->assertSame(['greeting', 'limit', 'size', 'places', 'apiKey'], array_keys($fields));
        $this->assertSame(['label' => 'Greeting', 'type' => 'string', 'isLocalized' => true], array_intersect_key($fields['greeting'], ['label' => 1, 'type' => 1, 'isLocalized' => 1]));
        $this->assertSame([['value' => 'small', 'label' => 'Yes'], ['value' => 'large', 'label' => 'No']], $fields['size']['options']);
        $this->assertTrue($fields['apiKey']['isSecret'] && $fields['apiKey']['hasValue'] && $fields['apiKey']['isRequired']);
    }

    public function test_only_what_is_sent_changes(): void
    {
        $this->actAs(Role::Manager);
        $settings = $this->plugins->settings('example', $this->journal);
        $settings->setEnabled(true);
        $settings->update(['greeting' => ['en' => 'Hello', 'fr_CA' => 'Bonjour'], 'limit' => 7, 'api_key' => 'secret']);

        $this->patchJson("$this->url/example/settings", ['greeting' => ['en' => 'Hi'], 'size' => 'large', 'places' => ['top']])->assertOk()
            ->assertJsonPath('data.values', ['greeting' => ['en' => 'Hi', 'fr_CA' => 'Bonjour'], 'limit' => 7, 'size' => 'large', 'places' => ['top']]);
        $this->assertSame('secret', $settings->get('api_key'));

        $this->patchJson("$this->url/example/settings", ['apiKey' => 'other', 'size' => null])->assertOk()
            ->assertJsonPath('data.values.size', null)
            ->assertDontSee('other');
        $this->assertSame('other', $settings->get('api_key'));
    }

    public function test_invalid_settings_are_reported_by_name(): void
    {
        $this->actAs(Role::Manager);
        $this->enablePlugin('example', $this->journal);

        $this->patchJson("$this->url/example/settings", [
            'limit' => 'many', 'size' => 'huge', 'places' => ['left'], 'apiKey' => '', 'lastRun' => 'now', 'enabled' => false,
        ])->assertJsonValidationErrors(['limit', 'size', 'places.0', 'apiKey', 'lastRun', 'enabled']);
    }

    public function test_others_are_refused(): void
    {
        $this->enablePlugin('example', $this->journal);
        $this->getJson($this->url)->assertUnauthorized();
        $this->actAs(Role::SectionEditor);

        $this->getJson($this->url)->assertForbidden();
        $this->patchJson("$this->url/example", ['isEnabled' => false])->assertForbidden();
        $this->getJson("$this->url/example/settings")->assertForbidden();
        $this->patchJson("$this->url/example/settings", ['limit' => 1])->assertForbidden();
    }

    private function actAs(Role $role): void
    {
        Sanctum::actingAs($this->userWithRole($role, $this->journal));
    }
}
