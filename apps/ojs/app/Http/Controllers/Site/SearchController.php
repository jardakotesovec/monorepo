<?php

namespace App\Http\Controllers\Site;

use App\Queries\Articles;
use App\Website\GalleyLinks;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Search\SearchPage;

/** Finds articles in a journal, or in all journals of the site. */
final readonly class SearchController
{
    public function __construct(private SearchPage $search, private GalleyLinks $galleys) {}

    public function ofJournal(Request $request, Journal $journal): View
    {
        return $this->page($request, $journal);
    }

    public function ofSite(Request $request): View
    {
        return $this->page($request, null);
    }

    private function page(Request $request, ?Journal $journal): View
    {
        $page = $this->search->of($request, $journal, [...Articles::SUMMARY, ...GalleyLinks::WITH]);

        return view('pages.search', [
            ...$page,
            'galleys' => $page['results'] === null ? [] : $this->galleys->textsOfAnyJournal($page['results']->getCollection()),
            'browseUrl' => $journal === null ? url('/') : url("$journal->path/issue/archive"),
        ]);
    }
}
