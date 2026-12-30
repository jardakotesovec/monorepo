<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\SearchResultResource;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Extensions\Contracts\SearchEngine;
use Pkp\Core\Http\Requests\Search\SearchRequest;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Search\FoundWorks;

/** Published preprints for everybody. Without any condition these are all of them, the newest first. */
final readonly class SearchController
{
    public function __construct(private SearchEngine $engine, private FoundWorks $preprints) {}

    public function ofServer(SearchRequest $request, Server $server): AnonymousResourceCollection
    {
        return $this->search($request, $server);
    }

    public function ofSite(SearchRequest $request): AnonymousResourceCollection
    {
        return $this->search($request, null);
    }

    private function search(SearchRequest $request, ?Server $server): AnonymousResourceCollection
    {
        $found = $this->engine->search($request->toQuery($server), $request->integer('page', 1), $request->perPage());

        return SearchResultResource::collection($this->preprints->page($found, ['contributors', 'section', 'galleys.submissionFile.genre']));
    }
}
