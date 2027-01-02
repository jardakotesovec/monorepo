<?php

namespace Tests\Feature;

use App\Catalog\Shelf;
use App\Enums\CatalogOrder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Pkp\Core\Models\Submission;
use Tests\ShelvesBooks;
use Tests\TestCase;

/** What the pages of the catalog give to their views. The views themselves belong to the themes. */
final class CatalogPagesTest extends TestCase
{
    use ShelvesBooks;

    public function test_the_catalog_has_all_books_the_featured_ones_first(): void
    {
        $plants = $this->series('plants');
        $this->series('animals');
        $closed = $this->series('stones', ['is_inactive' => true]);
        $moss = $this->book('Moss', '2026-03-01', $plants);
        $agate = $this->book('Agate', '2026-02-01', $closed);
        $fern = $this->book('Fern', '2026-01-01', $plants);
        new Shelf($this->press)->feature($fern->id, true);

        $page = $this->guest()->get('/moss/catalog')->assertOk();
        $this->assertBooks([$fern, $moss, $agate], $page);
        $page->assertViewHas('featured', [$fern->id])
            // Those with a book, also when nobody can submit to them any more.
            ->assertViewHas('series', fn ($series) => $series->pluck('title')->all() === ['Plants', 'Stones']);

        $this->press->update(['catalog_sort_option' => CatalogOrder::TitleAsc->value]);
        $this->assertBooks([$fern, $agate, $moss], $this->get('/moss/catalog'));
    }

    public function test_a_long_catalog_has_pages(): void
    {
        $moss = $this->book('Moss', '2026-03-01');
        $fern = $this->book('Fern', '2026-02-01');
        $this->press->update(['items_per_page' => 1]);

        $this->guest();
        $this->assertBooks([$moss], $this->get('/moss/catalog'))->assertViewHas('books', fn ($books) => $books->total() === 2 && $books->lastPage() === 2);
        $this->assertBooks([$fern], $this->get('/moss/catalog?page=2'));
        $this->get('/moss/catalog?page=3')->assertNotFound();

        $this->get('/moss/catalog/page/2')->assertMovedPermanently()->assertRedirect('/moss/catalog?page=2');
        $this->get('/moss/catalog/index')->assertMovedPermanently()->assertRedirect('/moss/catalog');
        $this->get('/moss/catalog/series/plants/2')->assertRedirect('/moss/catalog/series/plants?page=2');
        $this->get('/moss/catalog/category/green/1')->assertRedirect('/moss/catalog/category/green');
        $this->get('/moss/catalog/category/page/2')->assertRedirect('/moss/catalog/category/page?page=2');
    }

    public function test_a_series_has_its_books_and_new_releases(): void
    {
        $series = $this->series('plants', ['prefix' => ['en' => 'The', 'fr' => 'Les'], 'description' => ['en' => '<p>All that is green.</p>'], 'online_issn' => '2049-3630']);
        [$ten, $nine, $none] = [$this->book('Moss', '2026-03-01', $series), $this->book('Fern', '2026-02-01', $series), $this->book('Lichen', '2026-01-01', $series)];
        $ten->currentPublication->update(['series_position' => 'Book 10']);
        $nine->currentPublication->update(['series_position' => 'Book 9']);
        $this->book('Elsewhere', '2026-01-01');

        $this->guest();
        // As the press sorts its catalog
        $this->assertBooks([$ten, $nine, $none], $this->get('/moss/catalog/series/plants'))->assertViewHas('title', 'The Plants')->assertSee('2049-3630')->assertSee('All that is green.');

        $series->update(['sort_option' => CatalogOrder::SeriesPositionAsc->value]);
        $this->assertBooks([$nine, $ten, $none], $this->get('/moss/catalog/series/plants'));
        $series->update(['sort_option' => CatalogOrder::SeriesPositionDesc->value]);
        $this->assertBooks([$ten, $nine, $none], $this->get('/moss/catalog/series/plants'));

        $shelf = new Shelf($series);
        $shelf->feature($none->id, true);
        $shelf->release($nine->id, true);
        $shelf->release($ten->id, true);
        $page = $this->assertBooks([$none, $ten, $nine], $this->get('/moss/catalog/series/plants'))->assertViewHas('featured', [$none->id]);
        $this->assertBooks([$ten, $nine], $page, 'newReleases');

        $this->press->update(['items_per_page' => 1]);
        $this->assertBooks([], $this->get('/moss/catalog/series/plants?page=2'), 'newReleases');
        $this->get('/moss/catalog/series/Plants')->assertRedirect('/moss/catalog/series/plants');
    }

    public function test_a_category_has_its_place_among_the_others(): void
    {
        $science = $this->category('science');
        $biology = $this->category('biology', ['parent_id' => $science->id, 'sort_option' => CatalogOrder::TitleDesc]);
        $this->category('botany', ['parent_id' => $biology->id]);
        $this->category('art');
        [$fern, $moss] = [$this->book('Fern', '2026-03-01', $biology), $this->book('Moss', '2026-02-01', $biology)];

        // Only what stands first in this category. In 3.6 a book that is featured anywhere did.
        new Shelf($this->press)->feature($fern->id, true);
        new Shelf($biology)->release($fern->id, true);

        $page = $this->assertBooks([$moss, $fern], $this->guest()->get('/moss/catalog/category/biology'))
            ->assertViewHas('parents', fn (array $parents) => array_column($parents, 'path') === ['science'])
            ->assertViewHas('subcategories', fn ($all) => $all->pluck('path')->all() === ['botany']);
        $this->assertBooks([$fern], $page, 'newReleases');
        $this->get('/moss/catalog/category/Biology')->assertRedirect('/moss/catalog/category/biology');
        $this->get('/moss/catalog/category/biology?categoryPage=2')->assertRedirect('/moss/catalog/category/biology?page=2');
        $this->get('/moss/catalog/category/biology?categoryPage=1')->assertRedirect('/moss/catalog/category/biology');
    }

    public function test_the_page_of_new_releases_has_all_of_them(): void
    {
        [$fern, $moss, $agate] = [$this->book('Fern', '2026-01-01'), $this->book('Moss', '2026-02-01'), $this->book('Agate', '2026-03-01')];
        $shelf = new Shelf($this->press);
        array_map(fn (Submission $book) => $shelf->release($book->id, true), [$moss, $fern, $this->submission]);

        $this->assertBooks([$moss, $fern], $this->guest()->get('/moss/catalog/newReleases'));
        $shelf->release($moss->id, false);
        $this->assertBooks([$fern], $this->get('/moss/catalog/newReleases'))->assertDontSee('Agate');
    }

    public function test_more_books_need_no_more_queries(): void
    {
        [$series, $category] = [$this->series('plants'), $this->category('green')];
        $add = fn (string $title) => new Shelf($this->press)->release($this->book($title, '2026-01-01', $series, $category)->id, true);
        $count = fn () => array_map(
            fn (string $page) => count($this->queriesOf(fn () => $this->guest()->get("/moss/catalog$page")->assertOk())),
            ['', '/series/plants', '/category/green', '/newReleases'],
        );
        $add('Moss');
        $count(); // fills the caches
        $before = $count();

        array_map($add, ['Fern', 'Lichen', 'Agate']);

        $this->assertSame($before, $count());
    }

    /** Many books have a cover without a text, or none. The link around it needs a name. */
    public function test_a_cover_that_is_a_link_is_named_after_the_book(): void
    {
        $this->book('<i>Moss</i> & Co', '2026-03-01')->currentPublication->update(['cover_image' => ['en' => ['uploadName' => 'moss.png', 'altText' => '']]]);
        $this->book('Fern', '2026-02-01');

        $this->guest()->get('/moss/catalog')->assertOk()->assertSee('alt="Moss &amp; Co"', false)->assertSee('alt="Fern"', false)->assertDontSee('alt=""', false);
    }

    public function test_covers_are_small_in_lists(): void
    {
        $id = $this->as($this->manager)->postJson($this->url('sections'), [
            'title' => ['en' => 'Plants'], 'path' => 'plants', 'image' => ['uploadId' => $this->uploadPicture(300, 400), 'altText' => 'A meadow'],
        ])->assertCreated()->assertJsonPath('data.image.width', 300)->json('data.id');
        $this->submission->currentPublication()->first()->update(['series_id' => $id]);
        $this->patchJson($this->toPublication(), ['coverImage' => ['en' => ['uploadId' => $this->uploadPicture(400, 200), 'altText' => 'Moss']]])->assertOk();
        $this->postJson($this->toPublication('publish'))->assertOk();

        // The press shows them in 106 by 100 pixels.
        $cover = $this->guest()->get('/moss/catalog')->assertOk()->viewData('covers')->sole();
        $this->assertSame([106, 53, 'Moss'], [$cover['width'], $cover['height'], $cover['altText']]);
        $this->assertSame([106, 53], array_slice(getimagesize(Storage::disk('public')->path($this->inDisk($cover['url']))), 0, 2));

        $this->press->update(['cover_thumbnails_max_width' => 50]);
        $this->assertSame(50, $this->get('/moss/catalog')->viewData('covers')->sole()['width']);

        $this->assertSame(50, $this->get('/moss/catalog/series/plants')->viewData('cover')['width']);
        $full = $this->get("/moss/catalog/fullSize?type=series&id=$id")->assertRedirect()->headers->get('Location');
        $small = $this->get("/moss/catalog/thumbnail?type=series&id=$id")->assertRedirect()->headers->get('Location');
        $this->assertNotSame($full, $small);
        $this->get('/moss/catalog/thumbnail?type=series&id=999')->assertNotFound();
        $this->get('/moss/catalog/thumbnail?type=book&id=1')->assertNotFound();

        $this->submission->currentPublication()->first()->update(['series_id' => null]);
        Storage::disk('public')->assertExists([$this->inDisk($full), $this->inDisk($small)]);
        $this->as($this->manager)->deleteJson($this->url("sections/$id"))->assertNoContent();
        Storage::disk('public')->assertMissing([$this->inDisk($full), $this->inDisk($small)]);
    }

    public function test_a_page_leads_to_itself_in_other_languages(): void
    {
        $this->press->update(['supported_locales' => ['en', 'fr_CA']]);
        $this->series('plants');
        $this->category('green');
        $this->book('Moss', '2026-03-01');
        $this->guest();

        foreach (['catalog', 'catalog/newReleases', 'catalog/series/plants', 'catalog/category/green'] as $path) {
            $this->get("/moss/en/$path")->assertOk()
                ->assertSee("hreflang=\"en\" href=\"http://localhost/moss/en/$path\"", false)
                ->assertSee("hreflang=\"fr-CA\" href=\"http://localhost/moss/fr_CA/$path\"", false);
        }
    }

    private function uploadPicture(int $width, int $height): int
    {
        return $this->post($this->url('uploads'), ['file' => UploadedFile::fake()->image('cover.png', $width, $height)], ['Accept' => 'application/json'])->assertCreated()->json('data.id');
    }

    private function inDisk(string $url): string
    {
        return substr($url, strpos($url, "presses/{$this->press->id}/"));
    }

    /** @param list<Submission> $books */
    private function assertBooks(array $books, TestResponse $page, string $list = 'books'): TestResponse
    {
        $this->assertSame(
            array_map(fn (Submission $book) => $book->id, $books),
            collect($page->assertOk()->viewData($list)->all())->pluck('submission_id')->all(),
        );

        return $page;
    }
}
