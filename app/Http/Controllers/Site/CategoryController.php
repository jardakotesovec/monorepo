<?php

namespace App\Http\Controllers\Site;

use App\Files\PublicFiles;
use App\Models\Category;
use App\Models\Journal;
use App\Queries\Articles;
use App\Queries\CategoryList;
use App\Website\GalleyLinks;
use App\Website\Head;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The articles of a journal by subject. */
final readonly class CategoryController
{
    /** Of the page in the query of the address. */
    private const string PAGE = 'categoryPage';

    public function __construct(
        private CategoryList $categories,
        private Articles $articles,
        private GalleyLinks $galleys,
        private PublicFiles $files,
    ) {}

    public function show(Journal $journal, string $path): View|RedirectResponse
    {
        $all = $this->categories->all($journal);
        $category = $all->firstWhere('path', '===', $path);

        if ($category === null) {
            // With MySQL the case never mattered, and there are links to such addresses.
            $similar = $all->first(fn (Category $category) => strcasecmp($category->path, $path) === 0) ?? abort(404);

            return redirect()->to($similar->url(), 301);
        }

        $articles = $this->articles->inCategory($category)->with(GalleyLinks::WITH)
            ->paginate($journal->items_per_page, pageName: self::PAGE);
        $page = $articles->currentPage();
        abort_if($page > $articles->lastPage(), 404);
        $url = fn (int $page) => $category->url().($page > 1 ? '?'.self::PAGE."=$page" : '');
        $image = $this->files->describe($journal, $category->image);

        return view('pages.category', [
            'head' => Head::page(e($category->title))
                ->description($category->description)
                ->pageNumber($page)
                ->canonical(fn () => $url($page))
                ->image($image['url'] ?? null, $image['altText'] ?? null),
            'category' => $category,
            'parents' => $this->categories->above($category, $all),
            'subcategories' => $all->where('parent_id', $category->id),
            'image' => $image,
            'articles' => $articles,
            'galleys' => $this->galleys->ofArticles($journal, $articles),
            'url' => $url,
            'archiveUrl' => url("$journal->path/issue/archive"),
        ]);
    }

    public function image(Request $request, Journal $journal): RedirectResponse
    {
        abort_unless($request->query('type') === 'category', 404);
        $category = $journal->categories()->whereKey($request->integer('id'))->firstOrFail();

        return redirect()->away($this->files->url($journal, $category->image) ?? abort(404), 301);
    }
}
