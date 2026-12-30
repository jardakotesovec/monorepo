<?php

namespace App\Http\Controllers\Site;

use App\Queries\Preprints;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Search\SearchPage;

/** Finds preprints in a server, or in all servers of the site. */
final readonly class SearchController
{
    public function __construct(private SearchPage $search, private Preprints $preprints) {}

    public function ofServer(Request $request, Server $server): View
    {
        return $this->page($request, $server);
    }

    public function ofSite(Request $request): View
    {
        return $this->page($request, null);
    }

    private function page(Request $request, ?Server $server): View
    {
        $page = $this->search->of($request, $server, with: []);
        // Not above, as the search has loaded the submissions already, without their numbers.
        Collection::make($page['results']?->items())->load($this->preprints->summary());

        return view('pages.search', $page);
    }
}
