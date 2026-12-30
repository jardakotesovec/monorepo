<?php

namespace Tests\Feature\Content;

use Pkp\Core\Enums\NavigationMenuItemType as Type;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Enums\Role;
use Pkp\Core\Installation\NavigationDefaults;
use Pkp\Core\Models\NavigationMenu;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Website\CustomPage;
use Pkp\Core\Website\Menu;
use Pkp\Core\Website\MenuEntry;
use Tests\ActsAsSiteAdmin;

final class NavigationApiTest extends ContentTestCase
{
    use ActsAsSiteAdmin;

    public function test_a_menu_is_built_from_items(): void
    {
        $this->actAs(Role::Manager);
        [$a, $b, $c] = [$this->item(), $this->item(), $this->item()];

        $response = $this->postJson("$this->url/navigationMenus", ['title' => 'Main', 'area' => 'primary', 'items' => [
            ['itemId' => $b->id, 'children' => [['itemId' => $c->id], ['itemId' => $b->id]]], ['itemId' => $a->id],
        ]])->assertCreated()->assertJsonPath('data.items', [
            ['itemId' => $b->id, 'children' => [['itemId' => $c->id], ['itemId' => $b->id]]], ['itemId' => $a->id, 'children' => []],
        ]);
        $url = "$this->url/navigationMenus/{$response->json('data.id')}";

        $this->patchJson($url, ['title' => 'main'])->assertOk()->assertJsonCount(2, 'data.items')->assertJsonPath('data.area', 'primary');
        $this->patchJson($url, ['area' => null, 'items' => [['itemId' => $a->id]]])->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.area', null);
        $this->deleteJson($url)->assertNoContent();
        $this->getJson("$this->url/navigationMenuItems")->assertJsonCount(3, 'data');
    }

    public function test_a_menu_is_validated(): void
    {
        $this->actAs(Role::Manager);
        NavigationMenu::factory()->for($this->journal)->create(['title' => 'Main', 'area_name' => 'primary']);
        $item = $this->item();
        $foreign = NavigationMenuItem::factory()->create();

        $this->postJson("$this->url/navigationMenus", ['title' => 'Main', 'area' => 'primary', 'items' => [['itemId' => $foreign->id]]])
            ->assertJsonValidationErrors(['title', 'area', 'items']);
        $this->postJson("$this->url/navigationMenus", ['title' => 'MAIN', 'area' => 'nowhere'])->assertJsonValidationErrors(['title', 'area']);
        $this->postJson("$this->url/navigationMenus", ['title' => 'New', 'items' => [['itemId' => $item->id], ['itemId' => $item->id]]])->assertJsonValidationErrors(['items']);
        $this->postJson("$this->url/navigationMenus", ['title' => 'New', 'items' => [['itemId' => $item->id, 'children' => [['itemId' => $foreign->id]]]]])->assertJsonValidationErrors(['items']);
        $this->postJson("$this->url/navigationMenus", ['title' => 'New', 'items' => [['itemId' => $item->id, 'children' => [['itemId' => $item->id, 'children' => []]]]]])->assertUnprocessable();
    }

    public function test_items_of_all_kinds(): void
    {
        $this->actAs(Role::Manager);
        $url = "$this->url/navigationMenuItems";

        $this->getJson("$url/types")->assertOk()->assertJsonCount(count(Type::cases()) + 4, 'data');
        $page = $this->postJson($url, ['type' => 'custom', 'title' => ['en' => 'Team'], 'path' => 'about/our-team', 'content' => ['en' => '<p>We</p>']])->assertCreated()->json('data.id');
        $this->postJson($url, ['type' => 'remoteUrl', 'title' => ['en' => 'Blog'], 'remoteUrl' => ['en' => 'https://example.org']])->assertCreated();
        $this->postJson($url, ['type' => 'NMI_TYPE_CURRENT'])->assertCreated()->assertJsonPath('data.name', 'Current Issue')->assertJsonPath('data.title', []);

        $this->patchJson("$url/$page", ['title' => ['fr_CA' => 'Équipe']])->assertOk()->assertJsonPath('data.type', 'custom')->assertJsonPath('data.path', 'about/our-team');
        $this->deleteJson("$url/$page")->assertNoContent();
    }

    public function test_the_titles_of_an_item_in_other_languages(): void
    {
        $this->actAs(Role::Manager);
        app(NavigationDefaults::class)->create($this->journal);
        $title = fn (string $locale, Type $type) => $this->journal->navigationMenuItems()->where('type', $type->value)->latest('navigation_menu_item_id')->firstOrFail()->displayTitle(locale: $locale);
        $url = "$this->url/navigationMenuItems";

        $installed = $this->journal->navigationMenuItems()->where('type', Type::Contact->value)->firstOrFail();
        $this->patchJson("$url/$installed->id", ['type' => 'contact', 'title' => ['en' => 'Write to us']])->assertOk()->assertJsonPath('data.name', 'Write to us');
        $this->assertSame(['Write to us', __('about.contact', [], 'fr_CA')], [$title('en', Type::Contact), $title('fr_CA', Type::Contact)]);

        $this->postJson($url, ['type' => 'search', 'title' => ['en' => 'Find']])->assertCreated();
        $this->assertSame('Find', $title('fr_CA', Type::Search));

        $this->assertContains($this->app['auth']->user()->username, $this->getJson($url)->assertOk()->json('data.*.name'));
    }

    public function test_items_are_validated(): void
    {
        $this->actAs(Role::Manager);
        $url = "$this->url/navigationMenuItems";
        $this->item(['path' => 'taken']);

        $this->postJson($url, ['type' => 'nonsense'])->assertJsonValidationErrors(['type']);
        $this->postJson($url, ['type' => 'custom'])->assertJsonValidationErrors(['title.en', 'path']);
        $this->postJson($url, ['type' => 'remoteUrl', 'title' => ['en' => 'x']])->assertJsonValidationErrors(['remoteUrl.en']);
        $this->postJson($url, ['type' => 'remoteUrl', 'title' => ['en' => 'x'], 'remoteUrl' => ['en' => 'javascript:alert(1)']])->assertJsonValidationErrors(['remoteUrl.en']);
        foreach (['taken', 'login', 'LOGIN/x', 'about/contact', 'a//b', '../x', 'a b', '/a'] as $path) {
            $this->postJson($url, ['type' => 'custom', 'title' => ['en' => 'x'], 'path' => $path])->assertJsonValidationErrors(['path']);
        }
    }

    public function test_the_site_has_a_menu_of_its_own(): void
    {
        $this->actAsSiteAdmin();
        $url = '/api/v2/site/navigationMenuItems';

        $types = $this->getJson("$url/types")->assertOk()->json('data.*.type');
        $this->assertContains('administration', $types);
        $this->assertNotContains('NMI_TYPE_CURRENT', $types);
        $id = $this->postJson($url, ['type' => 'search'])->assertCreated()->json('data.id');
        $this->postJson($url, ['type' => 'NMI_TYPE_CURRENT'])->assertJsonValidationErrors(['type']);
        $this->postJson('/api/v2/site/navigationMenus', ['title' => 'Site', 'area' => 'primary', 'items' => [['itemId' => $id]]])->assertCreated();
        $this->getJson("$this->url/navigationMenuItems/$id")->assertNotFound();
        $this->deleteJson("$url/{$this->item()->id}")->assertNotFound();
    }

    public function test_only_managers_can(): void
    {
        $item = $this->item();
        $menu = NavigationMenu::factory()->for($this->journal)->create();
        $this->getJson("$this->url/navigationMenus")->assertUnauthorized();
        $this->actAs(Role::SectionEditor);

        foreach (["navigationMenus/$menu->id" => 'navigationMenus', "navigationMenuItems/$item->id" => 'navigationMenuItems'] as $one => $all) {
            $this->getJson("$this->url/$all")->assertForbidden();
            $this->postJson("$this->url/$all")->assertForbidden();
            $this->patchJson("$this->url/$one")->assertForbidden();
            $this->deleteJson("$this->url/$one")->assertForbidden();
        }
        $this->getJson("$this->url/navigationMenuItems/types")->assertForbidden();
    }

    public function test_readers_see_only_what_leads_somewhere(): void
    {
        app(NavigationDefaults::class)->create($this->journal);
        $this->journal->update(['publishing_mode' => PublishingMode::None, 'enable_announcements' => true, 'contact_name' => null, 'mailing_address' => null, 'privacy_statement' => []]);
        $titles = fn (array $entries) => array_map(fn (MenuEntry $entry) => $entry->title, $entries);
        $menu = app(Menu::class);

        $primary = $menu->in('primary', $this->journal, null);
        $this->assertSame(['Home', 'Announcements', 'About'], $titles($primary));
        $this->assertSame(url($this->journal->path), $primary[0]->url);
        $this->assertSame(['About the Journal', 'Submissions', 'Editorial Masthead'], $titles($primary[2]->children));
        $this->assertSame(['Register', 'Login'], $titles($menu->in('user', $this->journal, null)));

        $editor = $this->userWithRole(Role::SectionEditor, $this->journal);
        $user = $menu->in('user', $this->journal, $editor);
        $this->assertSame([$editor->username], $titles($user));
        $this->assertStringEndsWith('/dashboard/editorial', $user[0]->url);
        $this->assertSame(['Dashboard', 'View Profile', 'Logout'], $titles($user[0]->children));

        app(NavigationDefaults::class)->create(null);
        $this->assertSame(['Register', 'Login'], $titles($menu->in('user', Site::current(), null)));
        $this->assertSame([], $menu->in('unknown', $this->journal, null));
    }

    public function test_a_custom_page_shows_the_present_contact(): void
    {
        $this->journal->update(['contact_name' => 'A & B']);
        $this->item(['path' => 'team/all', 'title' => ['en' => 'Team'], 'content' => ['en' => '<p>{$contactName}</p>']]);

        $page = CustomPage::at('team/all', $this->journal);
        $this->assertSame(['Team', '<p>A &amp; B</p>'], [$page?->title, $page?->content]);
        $this->assertNull(CustomPage::at('team/all', Site::current()));
        $this->assertNull(CustomPage::at('team', $this->journal));
    }

    public function test_queries_do_not_depend_on_the_length(): void
    {
        $this->actAs(Role::Manager);
        $menu = NavigationMenu::factory()->for($this->journal)->create(['area_name' => 'primary']);
        $add = function () use ($menu) {
            $parent = $this->item();
            $menu->assignments()->create(['navigation_menu_item_id' => $parent->id, 'seq' => 1]);
            $menu->assignments()->create(['navigation_menu_item_id' => $this->item()->id, 'parent_id' => $parent->id, 'seq' => 1]);
        };
        $add();

        $this->assertSameQueries("$this->url/navigationMenus", $add);
        $this->assertSameQueries("$this->url/navigationMenuItems", $add);

        $count = fn () => count($this->queriesOf(fn () => app(Menu::class)->in('primary', $this->journal->fresh(), null)));
        $count();
        $before = $count();
        $add();
        $this->assertSame($before, $count());
    }

    /** @param array<string, mixed> $attributes */
    private function item(array $attributes = []): NavigationMenuItem
    {
        return NavigationMenuItem::factory()->for($this->journal)->create($attributes);
    }
}
