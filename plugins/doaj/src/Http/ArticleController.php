<?php

namespace Doaj\Http;

use App\Exceptions\StateConflict;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use Doaj\Article;
use Doaj\Articles;
use Doaj\DoajClient;
use Doaj\Jobs\RegisterArticle;
use Doaj\Record;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

/** Published articles, and what DOAJ knows of them. */
final readonly class ArticleController
{
    public function index(ListArticlesRequest $request, Journal $journal): AnonymousResourceCollection
    {
        return ArticleResource::collection($request->articles($journal)
            ->with(['submission.journal', 'issue', 'contributors'])
            ->paginate($request->perPage()))
            ->additional([
                'can' => ['register' => DoajClient::canAsk($journal)],
                // Whether an article can be in the list more than once.
                'hasVersions' => $journal->doi_versioning,
                // Why not.
                'notice' => match (true) {
                    DoajClient::canAsk($journal) => null,
                    config('ojs.sandbox') => __('common.sandbox'),
                    default => __('plugins.importexport.doaj.registrationIntro'),
                },
                // To narrow the list.
                'issues' => $journal->issues()->getQuery()->published()->ordered()->get()
                    ->map(fn (Issue $issue) => ['id' => $issue->id, 'label' => $issue->identification()]),
            ]);
    }

    /** In the queue. What is not good enough for DOAJ fails at once. */
    public function register(ChooseArticlesRequest $request, Journal $journal): JsonResponse
    {
        if (config('ojs.sandbox')) {
            throw new StateConflict('sandbox', __('common.sandbox'));
        }

        if (! DoajClient::canAsk($journal)) {
            throw new StateConflict('no_api_key', __('plugins.importexport.doaj.registrationIntro'));
        }

        $versions = $request->versions();
        $versions->load(Articles::RECORD);

        DB::transaction(fn () => $versions->each(function (Publication $version) use ($journal) {
            $article = Article::of($version, $journal);
            $problems = new Record($version)->problems();

            if ($problems !== []) {
                $article->failed(implode(' ', $problems));

                return;
            }

            $article->submitted();
            RegisterArticle::dispatch($journal, $version)->afterCommit();
        }));

        return ArticleResource::collection($versions)->response()->setStatusCode(202);
    }

    /** They are registered already, in another way. */
    public function markRegistered(ChooseArticlesRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $versions = $request->versions();
        DB::transaction(fn () => $versions->each(fn (Publication $version) => Article::of($version, $journal)->markRegistered()));

        return ArticleResource::collection($versions);
    }
}
