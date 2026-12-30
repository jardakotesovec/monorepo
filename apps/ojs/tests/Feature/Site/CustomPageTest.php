<?php

namespace Tests\Feature\Site;

use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\NavigationMenuItem;

final class CustomPageTest extends PageTestCase
{
    public function test_managers_write_pages_at_any_address(): void
    {
        $this->journal->update(['contact_name' => 'Ada <b>']);
        $item = $this->page('editors/board', ['title' => ['en' => 'Board', 'fr_CA' => 'Comité'], 'content' => ['en' => '<p style="color:red">Ask {$contactName}</p>']]);

        $this->visit('/physics/editors/board')->assertOk()
            ->assertSee('<title>Board | Physics Today</title>', false)
            ->assertSee('<p style="color:red">Ask Ada &lt;b&gt;</p>', false);
        $this->visit("/physics/navigationMenu/view/$item->id")->assertRedirect('http://localhost/physics/en/editors/board');
        $this->visit('/physics/fr_CA/editors/board')->assertOk()->assertSee('Comité');

        foreach (['editors', 'editors/board/more', 'nothing'] as $path) {
            $this->visit("/physics/$path")->assertNotFound();
        }
    }

    public function test_they_belong_to_one_journal(): void
    {
        $other = NavigationMenuItem::factory()->for(Journal::factory())->create(['path' => 'theirs']);
        $site = NavigationMenuItem::factory()->create(['context_id' => null, 'path' => 'press', 'title' => ['en' => 'Our press']]);

        $this->visit('/physics/theirs')->assertNotFound();
        $this->visit("/physics/navigationMenu/view/$other->id")->assertNotFound();
        $this->visit('/physics/press')->assertNotFound();
        $this->visit('/index/press')->assertOk()->assertSee('Our press');
        $this->visit("/physics/navigationMenu/view/$site->id")->assertNotFound();
        $this->visit('/index/nothing')->assertNotFound();
    }

    public function test_only_custom_items_are_pages(): void
    {
        $link = $this->page('link', ['type' => NavigationMenuItemType::RemoteUrl->value]);

        $this->visit('/physics/link')->assertNotFound();
        $this->visit("/physics/navigationMenu/view/$link->id")->assertNotFound();
    }

    public function test_those_at_an_address_of_the_application_take_its_place(): void
    {
        $this->journal->update(['enable_announcements' => true, 'reader_information' => ['en' => '<p>Built in</p>']]);

        foreach (['about', 'about/contact', 'about/editorialMasthead', 'information/readers', 'announcement', 'search', 'issue/current', 'issue/archive'] as $path) {
            $this->visit("/physics/$path")->assertOk()->assertDontSee('Written by us');
            $this->page($path, ['content' => ['en' => '<p>Written by us</p>']]);
            $this->visit("/physics/$path")->assertOk()->assertSee('Written by us');
        }
    }

    /** @param array<string, mixed> $attributes */
    private function page(string $path, array $attributes = []): NavigationMenuItem
    {
        return NavigationMenuItem::factory()->for($this->journal)->create(['path' => $path, ...$attributes]);
    }
}
