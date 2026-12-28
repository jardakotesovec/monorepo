<?php

namespace App\Http\Controllers\Api\Search;

use App\Enums\PublishingMode;
use App\Extensions\Contracts\SearchEngine;
use App\Http\Requests\Search\SearchRequest;
use App\Http\Resources\Search\SearchResultResource;
use App\Models\Journal;
use App\Models\Publication;
use App\Payments\Access;
use App\Search\FoundArticles;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

/** Published articles for everybody. Without any condition these are all of them, the newest first. */
final readonly class SearchController
{
    public function __construct(private SearchEngine $engine, private FoundArticles $articles, private Access $access) {}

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
        $articles = $this->articles->load($found, ['contributors', 'section', 'issue', 'galleys']);

        foreach ($articles->groupBy('submission.context_id') as $ofJournal) {
            $this->access->of($request, $ofJournal->first()->submission->journal)->prepare($ofJournal);
        }

        $results = $articles->map(fn (Publication $article) => new SearchResultResource(
            $article,
            $this->access->of($request, $article->submission->journal)->toArticle($article),
        ));

        return SearchResultResource::collection(new LengthAwarePaginator($results->values(), $found->total(), $found->perPage(), $found->currentPage(), [
            'path' => LengthAwarePaginator::resolveCurrentPath(),
        ])->withQueryString());
    }
}
