<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\SearchResultResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Extensions\Contracts\SearchEngine;
use Pkp\Core\Http\Requests\Search\SearchRequest;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Search\FoundWorks;

/** Published books for everybody. Without any condition these are all of them, the newest first. */
final readonly class SearchController
{
    public function __construct(private SearchEngine $engine, private FoundWorks $books) {}

    public function ofPress(SearchRequest $request, Press $press): AnonymousResourceCollection
    {
        return $this->search($request, $press);
    }

    public function ofSite(SearchRequest $request): AnonymousResourceCollection
    {
        return $this->search($request, null);
    }

    private function search(SearchRequest $request, ?Press $press): AnonymousResourceCollection
    {
        $found = $this->engine->search($request->toQuery($press), $request->integer('page', 1), $request->perPage());

        return SearchResultResource::collection($this->books->page($found, ['contributors', 'section', 'publicationFormats']));
    }
}
