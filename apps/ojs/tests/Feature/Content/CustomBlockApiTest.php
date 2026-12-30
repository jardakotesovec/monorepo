<?php

namespace Tests\Feature\Content;

use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Plugins\PluginSettingsStore;
use Pkp\Core\Support\Localized;
use Pkp\Core\Website\Blocks\CustomBlock;
use Pkp\Core\Website\Blocks\CustomBlocks;
use Tests\ActsAsSiteAdmin;

final class CustomBlockApiTest extends ContentTestCase
{
    use ActsAsSiteAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->url .= '/customBlocks';
    }

    public function test_a_block_is_written_changed_and_deleted(): void
    {
        $this->actAs(Role::Manager);

        $block = $this->postJson($this->url, ['title' => ['en' => 'Hours', 'fr_CA' => 'Heures'], 'content' => ['en' => '<p style="color:red">9–5</p>']])
            ->assertCreated()->assertJsonPath('data.showTitle', false)->assertJsonPath('data.content.en', '<p style="color:red">9–5</p>')->json('data');
        $this->journal->update(['sidebar' => ['browseblockplugin', $block['key']]]);

        $this->patchJson("$this->url/{$block['key']}", ['title' => ['fr_CA' => null], 'showTitle' => true])->assertOk()
            ->assertExactJson(['data' => ['key' => $block['key'], 'title' => ['en' => 'Hours'], 'content' => $block['content'], 'showTitle' => true]]);
        $this->getJson($this->url)->assertOk()->assertJsonPath('data.*.key', [$block['key']]);
        $this->getJson(str_replace('customBlocks', 'sidebarBlocks', $this->url))->assertJsonFragment(['key' => $block['key'], 'title' => 'Hours (Custom Block)']);

        $this->deleteJson("$this->url/{$block['key']}")->assertNoContent();
        $this->getJson($this->url)->assertJsonCount(0, 'data');
        $this->assertSame(['browseblockplugin'], $this->journal->fresh()->sidebar);
    }

    public function test_blocks_of_before_are_there(): void
    {
        $this->actAs(Role::Manager);
        $store = app(PluginSettingsStore::class);
        $store->write('customblockmanagerplugin', $this->journal->id, ['blocks' => '["Opening-Hours"]']);
        $store->write('opening-hours', $this->journal->id, ['blockTitle' => '{"en":"Hours"}', 'blockContent' => '{"en":"9–5"}']);

        $this->getJson($this->url)->assertJsonPath('data.0.key', 'opening-hours')->assertJsonPath('data.0.title.en', 'Hours')->assertJsonPath('data.0.showTitle', false);
    }

    public function test_input_is_validated(): void
    {
        $this->actAs(Role::Manager);

        $this->postJson($this->url, ['content' => ['en' => 'x']])->assertJsonValidationErrors(['title']);
        $this->postJson($this->url, ['title' => ['de' => 'x', 'en' => 'y']])->assertUnprocessable();
        $this->postJson($this->url, ['title' => ['en' => 'x'], 'key' => 'browseblockplugin'])->assertUnprocessable();
    }

    public function test_only_managers_write_blocks_and_only_those_of_their_journal(): void
    {
        $other = Journal::factory()->create();
        $foreign = new CustomBlock('custom-foreign', new Localized(['en' => 'Foreign']), new Localized([]), true);
        app(CustomBlocks::class)->save($other, $foreign);

        $this->getJson($this->url)->assertUnauthorized();
        $this->actAs(Role::Author);
        $this->getJson($this->url)->assertForbidden();
        $this->postJson($this->url, ['title' => ['en' => 'x']])->assertForbidden();

        $this->actAs(Role::Manager);
        $this->patchJson("$this->url/custom-foreign", ['title' => ['en' => 'Mine']])->assertNotFound();
        $this->deleteJson("$this->url/custom-foreign")->assertNotFound();
        $this->deleteJson("$this->url/eidostheme")->assertNotFound();
        $this->getJson('/api/v2/site/customBlocks')->assertForbidden();
    }
}
