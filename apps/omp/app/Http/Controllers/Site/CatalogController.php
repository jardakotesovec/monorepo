<?php

namespace App\Http\Controllers\Site;

use App\Catalog\Covers;
use App\Catalog\Shelf;
use App\Events\ContentViewed;
use App\Queries\Books;
use App\Website\SeriesLink;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Queries\CategoryList;
use Pkp\Core\Support\Localized;
use Pkp\Core\Website\Head;

/** The books of a press: all, the new ones, those of a series, and those of a category. */
final readonly class CatalogController
{
    public function __construct(private Books $books, private Covers $covers) {}

    public function index(Press $press): View
    {
        $catalog = view('pages.catalog', [
            ...$this->list($press, $press, __('navigation.catalog'), null, fn () => url("$press->path/catalog")),
            'series' => $this->books->series($press)->map(fn (Series $series) => SeriesLink::to($press, $series)),
        ]);
        event(ContentViewed::homepage($press));

        return $catalog;
    }

    /** All of them on one page. */
    public function newReleases(Press $press): View
    {
        $books = $this->books->newReleases($press)->get();

        return view('pages.catalog-new-releases', [
            'head' => Head::page(__('catalog.newReleases'))->canonical(fn () => url("$press->path/catalog/newReleases")),
            'title' => __('catalog.newReleases'),
            'books' => $books,
            'covers' => $this->covers->ofBooks($books),
        ]);
    }

    public function series(Press $press, string $path): View|RedirectResponse
    {
        $series = $this->find($press->sections()->get(), $path)->setRelation('context', $press);
        $present = $series->getAttribute('path');
        $url = fn () => url("$press->path/catalog/series/$present");

        if ($present !== $path) {
            return redirect()->to($url(), 301);
        }

        $page = view('pages.catalog-series', [
            ...$this->list($press, $series, (string) $series->name(), $series->description, $url),
            ...$this->newOn($series),
            'series' => SeriesLink::to($press, $series),
        ]);
        event(ContentViewed::series($press, $series));

        return $page;
    }

    public function category(Request $request, Press $press, string $path, CategoryList $categories): View|RedirectResponse
    {
        $all = $categories->all($press);
        $category = $this->find($all, $path);

        if ($category->path !== $path) {
            return redirect()->to($category->url(), 301);
        }

        // The name of the page in version 3
        if ($request->has('categoryPage')) {
            $number = $request->integer('categoryPage');

            return redirect()->to($category->url().($number > 1 ? "?page=$number" : ''), 301);
        }

        return view('pages.catalog-category', [
            ...$this->list($press, $category, (string) $category->title, $category->description, fn () => $category->url()),
            ...$this->newOn($category),
            'category' => $category,
            'parents' => $categories->above($category, $all),
            'subcategories' => $all->where('parent_id', $category->id)->values(),
        ]);
    }

    /** In version 3 the number of the page was a part of the address. */
    public function numberedPage(Request $request, Press $press): RedirectResponse
    {
        $number = (int) $request->route('number');
        // "catalog/page/2", but "catalog/series/{path}/2"
        $list = dirname($request->path(), $request->route('path') === null ? 2 : 1);

        return redirect()->to(url($list).($number > 1 ? "?page=$number" : ''), 301);
    }

    /**
     * What the pages have in common.
     *
     * @param  Closure(): string  $address  in the language that is on when it is called
     * @return array<string, mixed>
     */
    private function list(Press $press, Press|Series|Category $place, string $title, ?Localized $description, Closure $address): array
    {
        $books = $this->books->of($place)->paginate($press->items_per_page);
        $page = $books->currentPage();
        abort_if($page > $books->lastPage(), 404);
        $url = fn (int $page) => $address().($page > 1 ? "?page=$page" : '');
        $pictures = $place instanceof Press ? [null, null] : [$this->covers->small($press, $place), $this->covers->full($press, $place)];

        return [
            'head' => Head::page(e($title))->description($description)->pageNumber($page)->canonical(fn () => $url($page))->image($pictures[1]['url'] ?? null, $pictures[1]['altText'] ?? null),
            'title' => $title,
            'description' => $description,
            'cover' => $pictures[0],
            'books' => $books,
            'covers' => $this->covers->ofBooks($books->getCollection()),
            /** The numbers of the submissions, see $book->submission_id */
            'featured' => new Shelf($place)->featured(),
            'url' => $url,
        ];
    }

    /** @return array<string, mixed> only for the first page */
    private function newOn(Series|Category $place): array
    {
        $books = request()->integer('page', 1) > 1 ? collect() : $this->books->newReleases($place)->get();

        return ['newReleases' => $books, 'newReleaseCovers' => $this->covers->ofBooks($books)];
    }

    /**
     * With MySQL the case never mattered, and there are links to such addresses.
     *
     * @template T of Series|Category
     *
     * @param  Collection<int, T>  $all
     * @return T
     */
    private function find(Collection $all, string $path): Series|Category
    {
        return $all->first(fn (Series|Category $one) => $one->path === $path)
            ?? $all->first(fn (Series|Category $one) => strcasecmp($one->path, $path) === 0)
            ?? abort(404);
    }
}
