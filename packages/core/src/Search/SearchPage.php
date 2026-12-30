<?php

namespace Pkp\Core\Search;

use Illuminate\Database\Eloquent\Collection as Contexts;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Extensions\Contracts\SearchEngine;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Section;
use Pkp\Core\Queries\CategoryList;
use Pkp\Core\Queries\Works;
use Pkp\Core\Website\Head;
use Pkp\Core\Website\Themes;

/** What the page of the search shows: the form with its choices, and what was found. */
final readonly class SearchPage
{
    private const string PAGE = 'searchPage';

    private const int PER_PAGE_OF_SITE = 25;

    public function __construct(
        private SearchEngine $engine,
        private FoundWorks $found,
        private Works $works,
        private CategoryList $categories,
        private Themes $themes,
    ) {}

    /**
     * @param  Context|null  $context  null for the search in all contexts of the site
     * @param  list<string>  $with  relations of the publications that a result shows
     * @return array{
     *     head: Head, form: SearchForm, results: LengthAwarePaginator<int, Publication>|null, isSite: bool, url: string,
     *     choices: array{years: list<int>, contexts: Contexts<int, Context>|null, sections: array<int, string>, categories: array<int, string>},
     * }
     */
    public function of(Request $request, ?Context $context, array $with): array
    {
        $sections = $context === null ? [] : $this->sections($context);
        $categories = $context === null ? [] : $this->categories->all($context)
            ->mapWithKeys(fn (Category $category) => [$category->id => (string) $category->title])->all();
        $form = SearchForm::of($request)->limitedTo(array_keys($sections), array_keys($categories));
        $url = url(($context->path ?? 'index').'/search');
        $contexts = $context === null ? Context::query()->openToEverybody()->orderBy('seq')->get() : null;
        $isShown = ! $form->isEmpty() || $this->themes->current()->contents()->searchListsAll;
        $head = Head::page($form->text === '' ? __('common.search') : __('search.resultsFor', ['phrase' => $form->text]));

        return [
            'head' => $form->parameters() === [] ? $head : $head->noIndex(),
            'form' => $form,
            'results' => $isShown ? $this->results($form, $context, $contexts, $request, $url, $with) : null,
            'choices' => [
                'years' => $this->years($context),
                'contexts' => $contexts,
                'sections' => $sections,
                'categories' => $categories,
            ],
            'isSite' => $context === null,
            'url' => $url,
        ];
    }

    /**
     * @param  Contexts<int, Context>|null  $contexts  to choose from
     * @param  list<string>  $with
     * @return LengthAwarePaginator<int, Publication>
     */
    private function results(SearchForm $form, ?Context $context, ?Contexts $contexts, Request $request, string $url, array $with): LengthAwarePaginator
    {
        $page = max(1, min(100000, $request->integer(self::PAGE, 1)));
        $found = $this->engine->search($form->toQuery($context ?? $contexts?->find($form->contextId)), $page, $context->items_per_page ?? self::PER_PAGE_OF_SITE);
        abort_if($page > $found->lastPage(), 404);

        return new LengthAwarePaginator($this->found->load($found, $with), $found->total(), $found->perPage(), $page, ['path' => $url, 'pageName' => self::PAGE])
            ->appends($form->parameters());
    }

    /** @return array<int, string> titles by id, also of those that take no new works */
    private function sections(Context $context): array
    {
        return $context->sections()->orderBy('seq')->get()
            ->mapWithKeys(fn (Section $section) => [$section->id => (string) $section->name()])
            ->all();
    }

    /** @return list<int> in which something was published, the last first */
    private function years(?Context $context): array
    {
        $dates = $this->works->latest($context)->toBase()->reorder()
            ->selectRaw('min(publications.date_published) as first, max(publications.date_published) as last')
            ->first();

        return $dates?->first === null ? [] : range((int) substr($dates->last, 0, 4), (int) substr($dates->first, 0, 4));
    }
}
