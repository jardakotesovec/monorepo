<?php

namespace Tests\Feature;

use App\Catalog\Shelf;
use Illuminate\Support\Facades\DB;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** How readers get to the catalog: from the home page, from the block "Browse" and from the menus. */
final class WaysToBooksTest extends TestCase
{
    use ShelvesBooks;

    public function test_the_home_page_has_featured_books_and_new_releases_if_the_press_wants_them(): void
    {
        [$fern, $moss, $agate] = [$this->book('Fern', '2026-01-01'), $this->book('Moss', '2026-02-01'), $this->book('Agate', '2026-03-01')];
        $shelf = new Shelf($this->press);
        $shelf->feature($fern->id, true);
        $shelf->release($moss->id, true);

        $this->guest()->get('/moss')->assertOk()->assertDontSee('Fern')->assertDontSee('Moss</a>', false);
        $this->press->update(['display_featured_books' => true, 'display_new_releases' => true]);
        $this->get('/moss')->assertSeeInOrder([__('catalog.featured').'</h2>', 'Fern', __('catalog.newReleases').'</h2>', 'Moss'], false)->assertDontSee('Agate');

        // No heading without a book.
        $shelf->release($moss->id, false);
        $this->get('/moss')->assertSee('Fern')->assertDontSee(__('catalog.newReleases').'</h2>', false);
    }

    public function test_the_block_has_what_the_press_chose(): void
    {
        $science = $this->category('science');
        $this->category('art');
        $this->category('biology', ['parent_id' => $science->id]);
        $this->series('plants', ['prefix' => ['en' => 'The']]);
        $this->series('closed', ['is_inactive' => true]);
        $this->press->update(['sidebar' => ['browseblockplugin']]);

        $page = $this->guest()->get('/moss/catalog/category/biology')->assertOk();
        $page->assertSeeInOrder(['block_browse', '/catalog/newReleases"', 'Science', 'Biology', 'The Plants'], false)->assertDontSee('Closed');
        $page->assertSee('is_sub current', false);

        $this->as($this->manager)->patchJson($this->url('settings/appearance'), ['browseLists' => ['series']])->assertOk()->assertJsonPath('data.browseLists', ['series']);
        $this->patchJson($this->url('settings/appearance'), ['browseLists' => ['books']])->assertJsonValidationErrors('browseLists.0');
        $this->guest()->get('/moss/about')->assertSee('The Plants')->assertDontSee('Science')->assertDontSee('/catalog/newReleases"', false);

        $this->press->update(['browse_lists' => []]);
        $this->get('/moss/about')->assertDontSee('block_browse');
    }

    public function test_the_block_keeps_the_choice_of_version_3(): void
    {
        foreach (['browseNewReleases' => '1', 'browseCategories' => '0', 'browseSeries' => '1'] as $name => $value) {
            DB::table('plugin_settings')->insert(['plugin_name' => 'browseblockplugin', 'context_id' => $this->press->id, 'setting_name' => $name, 'setting_value' => $value, 'setting_type' => 'bool']);
        }
        DB::table('press_settings')->where('setting_name', 'browseLists')->delete();

        $migration = require database_path('migrations/2026_02_21_000101_keep_the_lists_of_browse.php');
        $migration->up();
        // A second time changes nothing.
        $migration->up();
        $this->assertSame(['newReleases', 'series'], $this->press->fresh()->getAttribute('browse_lists'));

        $migration->down();
        // The usual
        $this->assertSame(['newReleases', 'categories', 'series'], $this->press->fresh()->getAttribute('browse_lists'));
    }

    public function test_menus_lead_to_one_series_and_one_category(): void
    {
        $url = $this->url('navigationMenuItems');
        $types = fn () => collect($this->as($this->manager)->getJson("$url/types")->assertOk()->json('data'))->keyBy('type');
        $this->assertTrue($types()->has('NMI_TYPE_CATALOG'));
        $this->assertTrue($types()->has('NMI_TYPE_NEW_RELEASE'));
        // There is nothing to choose yet.
        $this->assertFalse($types()->has('NMI_TYPE_SERIES'));

        $series = $this->series('plants');
        $category = $this->category('green');
        $this->assertSame([['value' => (string) $series->id, 'title' => 'Plants']], $types()['NMI_TYPE_SERIES']['choices']);
        $this->assertSame([['value' => (string) $category->id, 'title' => 'Green']], $types()['NMI_TYPE_CATEGORY']['choices']);

        $new = fn (string $type, ?int $path) => $this->postJson($url, ['type' => $type, 'title' => ['en' => "To $type"], 'path' => $path === null ? null : (string) $path]);
        $new('NMI_TYPE_SERIES', null)->assertJsonValidationErrors('path');
        $new('NMI_TYPE_SERIES', 999)->assertJsonValidationErrors('path');
        $items = array_map(fn (array $item) => ['itemId' => $new(...$item)->assertCreated()->json('data.id')], [['NMI_TYPE_SERIES', $series->id], ['NMI_TYPE_CATEGORY', $category->id], ['NMI_TYPE_NEW_RELEASE', null]]);
        $menu = $this->press->navigationMenus()->where('area_name', 'primary')->value('navigation_menu_id');
        $this->patchJson($this->url("navigationMenus/$menu"), ['items' => $items])->assertOk();

        $this->guest()->get('/moss/en/about')->assertOk()
            ->assertSee('/moss/en/catalog/series/plants"', false)->assertSee('/moss/en/catalog/category/green"', false)->assertSee('/moss/en/catalog/newReleases"', false);
        $series->delete();
        $this->get('/moss/en/about')->assertOk()->assertDontSee('To NMI_TYPE_SERIES');
    }
}
