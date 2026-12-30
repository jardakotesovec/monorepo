<?php

namespace App\Http\Controllers\Api\Search;

use App\Http\Resources\Search\SearchResultResource;
use App\Payments\Access;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Extensions\Contracts\SearchEngine;
use Pkp\Core\Http\Requests\Search\SearchRequest;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Publication;
use Pkp\Core\Search\FoundWorks;

/** Published articles for everybody. Without any condition these are all of them, the newest first. */
final readonly class SearchController
{
    public function __construct(private SearchEngine $engine, private FoundWorks $articles, private Access $access) {}

    public function ofJournal(SearchRequest $request, Journal $journal): AnonymousResourceCollection
    {
        abort_if($journal->publishing_mode === PublishingMode::None, 404);

        return $this->search($request, $journal);
    }

    public function ofSite(SearchRequest $request): AnonymousResourceCollection
    {
        return $this->search($request, null);
    }

    private function search(SearchRequest $request, ?Journal $journal): AnonymousResourceCollection
    {
        $found = $this->engine->search($request->toQuery($journal), $request->integer('page', 1), $request->perPage());
        $articles = $this->articles->page($found, ['contributors', 'section', 'issue', 'galleys']);

        foreach ($articles->getCollection()->groupBy('submission.context_id') as $ofJournal) {
            $this->access->of($request, $ofJournal->first()->submission->context)->prepare($ofJournal);
        }

        return SearchResultResource::collection($articles->through(fn (Publication $article) => new SearchResultResource(
            $article,
            $this->access->of($request, $article->submission->context)->toArticle($article),
        )));
    }
}
