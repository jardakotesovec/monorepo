<?php

namespace App\Http\Controllers\Site;

use App\Catalog\Covers;
use App\Queries\Books;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Search\SearchPage;

/** Finds books in a press, or in all presses of the site. */
final readonly class SearchController
{
    public function __construct(private SearchPage $search, private Covers $covers) {}

    public function ofPress(Request $request, Press $press): View
    {
        return $this->page($request, $press);
    }

    public function ofSite(Request $request): View
    {
        return $this->page($request, null);
    }

    private function page(Request $request, ?Press $press): View
    {
        $search = $this->search->of($request, $press, Books::SUMMARY);

        return view('pages.search', [...$search, 'covers' => $this->covers->ofBooks($search['results']?->getCollection() ?? collect())]);
    }
}
