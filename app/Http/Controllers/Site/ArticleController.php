<?php

namespace App\Http\Controllers\Site;

use App\Events\ContentViewed;
use App\Http\Controllers\Site\Concerns\FindsArticles;
use App\Models\Journal;
use App\Queries\Articles;
use App\Website\ArticleHead;
use App\Website\ArticlePresenter;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** The page of an article: abstract, metadata, reviews and comments. */
final readonly class ArticleController
{
    use FindsArticles;

    public function __construct(
        private Articles $articles,
        private ArticlePresenter $presenter,
        private ArticleHead $head,
    ) {}

    public function show(Request $request, Journal $journal): View|RedirectResponse
    {
        $publication = $this->findArticle($request, $journal);

        if ($redirect = $this->redirectToAddress($request, $publication)) {
            return $redirect;
        }

        $article = $this->articles->page($publication);
        event(ContentViewed::abstract($journal, $publication));

        return view('pages.article', [
            'head' => $this->head->of($article),
            ...$this->presenter->data($article, $request),
            'isPreview' => ! $publication->isPublished(),
            'workflowUrl' => $request->user()?->can('viewWorkflow', $article->submission)
                ? url("$journal->path/dashboard/editorial").'?'.http_build_query(['workflowSubmissionId' => $article->submission->id])
                : null,
        ]);
    }
}
