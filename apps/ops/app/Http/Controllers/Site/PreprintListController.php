<?php

namespace App\Http\Controllers\Site;

use App\Queries\Preprints;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Queries\CategoryList;
use Pkp\Core\Support\Localized;
use Pkp\Core\Website\Head;

/** The preprints of a server: all, those of a section, and those of a category. */
final readonly class PreprintListController
{
    /** Of the page in the query of the address, as in version 3. */
    private const string PAGE_OF_CATEGORY = 'categoryPage';

    private const int THUMBNAIL = 1024;

    public function __construct(private Preprints $preprints, private CategoryList $categories, private PublicFiles $files) {}

    public function index(Server $server): View
    {
        return view('pages.preprints', [
            'context' => $server,
            ...$this->list($server, $this->preprints->latest($server), __('archive.archives'), null, fn () => url("$server->path/preprints")),
        ]);
    }

    /** Also of a section that takes no more preprints. */
    public function section(Server $server, string $path): View|RedirectResponse
    {
        $section = $this->find($this->sections($server), $path);
        $present = $section->getAttribute('path');
        $url = fn () => url("$server->path/preprints/section/$present");

        if ($present !== $path) {
            return redirect()->to($url(), 301);
        }

        return view('pages.section', [
            ...$this->list($server, $this->preprints->inSection($section), (string) $section->title, $section->description, $url),
            'section' => $section,
        ]);
    }

    public function category(Server $server, string $path): View|RedirectResponse
    {
        $all = $this->categories->all($server);
        $category = $this->find($all, $path);

        if ($category->path !== $path) {
            return redirect()->to($category->url(), 301);
        }

        $image = $this->files->describe($server, $category->image);
        $page = $this->list($server, $this->preprints->inCategory($category), (string) $category->title, $category->description, $category->url(...), self::PAGE_OF_CATEGORY);
        $page['head']->image($image['url'] ?? null, $image['altText'] ?? null);

        return view('pages.category', [
            ...$page,
            'category' => $category,
            'parents' => $this->categories->above($category, $all),
            'subcategories' => $all->where('parent_id', $category->id)->values(),
            'thumbnail' => $this->thumbnail($server, $category),
        ]);
    }

    /** The other address of a category. Its pages have the same query. */
    public function movedCategory(Request $request, Server $server, string $path): RedirectResponse
    {
        $query = $request->getQueryString();

        return redirect()->to(route('catalog.category', [$server, $path]).($query === null ? '' : "?$query"), 301);
    }

    /** In version 3 the number of the page was a part of the address, that of the archive after "index". */
    public function numberedPage(Request $request, Server $server): RedirectResponse
    {
        [$path, $number] = [$request->route('path'), (int) $request->route('number')];
        $list = "$server->path/preprints".($path === null ? '' : "/section/$path");

        return redirect()->to(url($list).($number > 1 ? "?page=$number" : ''), 301);
    }

    public function numberedPageOfCategory(Request $request, Server $server): RedirectResponse
    {
        [$path, $number] = [$request->route('path'), (int) $request->route('number')];

        return redirect()->to(route('catalog.category', [$server, $path]).($number > 1 ? '?'.self::PAGE_OF_CATEGORY."=$number" : ''), 301);
    }

    /** The picture of a category had an address of its own in version 3, in both sizes. */
    public function image(Request $request, Server $server): RedirectResponse
    {
        abort_unless($request->query('type') === 'category', 404);
        $category = $server->categories()->whereKey($request->integer('id'))->firstOrFail();

        $url = $request->route('size') === 'thumbnail' ? $this->thumbnail($server, $category)['url'] ?? null : $this->files->url($server, $category->image);

        return redirect()->away($url ?? abort(404), 301);
    }

    /** @return array{name: string, url: string|null, width: int|null, height: int|null, altText: string|null}|null */
    private function thumbnail(Server $server, Category $category): ?array
    {
        return $this->files->describeSmall($server, $category->image, self::THUMBNAIL, self::THUMBNAIL);
    }

    /**
     * What the pages have in common.
     *
     * @param  Builder<Publication>  $preprints
     * @param  Closure(): string  $address  of the first page, asked again for every language
     * @return array{head: Head, title: string, description: Localized|null, preprints: mixed, url: mixed}
     */
    private function list(Server $server, Builder $preprints, string $title, ?Localized $description, Closure $address, string $pageName = 'page'): array
    {
        $preprints = $preprints->paginate($server->items_per_page, pageName: $pageName);
        $page = $preprints->currentPage();
        abort_if($page > $preprints->lastPage(), 404);
        $url = fn (int $page) => $address().($page > 1 ? "?$pageName=$page" : '');

        return [
            'head' => Head::page(e($title))->description($description)->pageNumber($page)->canonical(fn () => $url($page)),
            'title' => $title,
            'description' => $description,
            'preprints' => $preprints,
            'url' => $url,
        ];
    }

    /** @return Collection<int, Section> */
    private function sections(Server $server): Collection
    {
        return $server->sections()->orderBy('seq')->orderBy('section_id')->get()->each->setRelation('context', $server)->toBase();
    }

    /**
     * With MySQL the case never mattered, and there are links to such addresses.
     *
     * @template T of Section|Category
     *
     * @param  Collection<int, T>  $all
     * @return T
     */
    private function find(Collection $all, string $path): Section|Category
    {
        return $all->first(fn (Section|Category $one) => $one->path === $path)
            ?? $all->first(fn (Section|Category $one) => strcasecmp((string) $one->path, $path) === 0)
            ?? abort(404);
    }
}
