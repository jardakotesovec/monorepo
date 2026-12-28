<?php

namespace App\Http\Controllers\Site;

use App\Extensions\Contracts\SearchEngine;
use App\Models\Category;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Section;
use App\Queries\Articles;
use App\Queries\CategoryList;
use App\Search\FoundArticles;
use App\Search\SearchForm;
use App\Website\GalleyLinks;
use App\Website\Head;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection as Journals;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/** Finds articles in a journal, or in all journals of the site. */
final readonly class SearchController
{
    private const string PAGE = 'searchPage';

    private const int PER_PAGE_OF_SITE = 25;

    public function __construct(
        private SearchEngine $engine,
        private FoundArticles $found,
        private Articles $articles,
        private CategoryList $categories,
        private GalleyLinks $galleys,
    ) {}

    public function ofJournal(Request $request, Journal $journal): View
    {
        return $this->page($request, $journal);
    }

    public function ofSite(Request $request): View
    {
        return $this->page($request, null);
    }

    public function moved(Request $request, string $journalOrSite): RedirectResponse
    {
        $query = $request->getQueryString();

        return redirect()->to(url("$journalOrSite/search").($query === null ? '' : "?$query"), 301);
    }

    private function page(Request $request, ?Journal $journal): View
    {
        $sections = $journal === null ? [] : $this->sections($journal);
        $categories = $journal === null ? [] : $this->categories->all($journal)
            ->mapWithKeys(fn (Category $category) => [$category->id => (string) $category->title])->all();
        $form = SearchForm::of($request)->limitedTo(array_keys($sections), array_keys($categories));
        $url = url(($journal->path ?? 'index').'/search');
        $journals = $journal === null ? $this->journals() : null;
        $results = $form->isEmpty() ? null : $this->results($form, $journal, $journals, $request, $url);
        $head = Head::page($form->text === '' ? __('common.search') : __('plugins.themes.eidos.search.pageTitle', ['phrase' => $form->text]));

        return view('pages.search', [
            'head' => $form->parameters() === [] ? $head : $head->noIndex(),
            'form' => $form,
            'results' => $results,
            'galleys' => $results === null ? [] : $this->galleys->ofAnyJournal($results->getCollection()),
            'choices' => [
                'years' => $this->years($journal),
                'journals' => $journals,
                'sections' => $sections,
                'categories' => $categories,
            ],
            'isSite' => $journal === null,
            'url' => $url,
            'browseUrl' => $journal === null ? url('/') : url("$journal->path/issue/archive"),
        ]);
    }

    /**
     * @param  Journals<int, Journal>|null  $journals  to choose from
     * @return LengthAwarePaginator<int, Publication>
     */
    private function results(SearchForm $form, ?Journal $journal, ?Journals $journals, Request $request, string $url): LengthAwarePaginator
    {
        $page = max(1, min(100000, $request->integer(self::PAGE, 1)));
        $found = $this->engine->search($form->toQuery($journal ?? $journals?->find($form->journalId)), $page, $journal->items_per_page ?? self::PER_PAGE_OF_SITE);
        abort_if($page > $found->lastPage(), 404);

        return new LengthAwarePaginator(
            $this->found->load($found, [...Articles::SUMMARY, ...GalleyLinks::WITH]),
            $found->total(),
            $found->perPage(),
            $page,
            ['path' => $url, 'pageName' => self::PAGE],
        )->appends($form->parameters());
    }

    /** @return Journals<int, Journal> that can be searched */
    private function journals(): Journals
    {
        return Journal::query()->openToEverybody()->orderBy('seq')->get();
    }

    /** @return array<int, string> titles by id, also of those that take no new articles */
    private function sections(Journal $journal): array
    {
        return $journal->sections()->orderBy('seq')->get()
            ->mapWithKeys(fn (Section $section) => [$section->id => (string) $section->title])
            ->all();
    }

    /** @return list<int> in which something was published, the last first */
    private function years(?Journal $journal): array
    {
        $dates = $this->articles->latest($journal)->toBase()->reorder()
            ->selectRaw('min(publications.date_published) as first, max(publications.date_published) as last')
            ->first();

        return $dates?->first === null ? [] : range((int) substr($dates->last, 0, 4), (int) substr($dates->first, 0, 4));
    }
}
