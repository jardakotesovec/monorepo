<?php

namespace App\Http\Controllers\Api;

use App\Actions\Issues\ArrangeIssue;
use App\Actions\Issues\RemoveFromIssue;
use App\Actions\Publications\MarkPublicationChanged;
use App\Http\Requests\ArrangeIssueRequest;
use App\Http\Requests\UpdateIssueArticleRequest;
use App\Http\Resources\IssueContentsResource;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Queries\Articles;
use App\Queries\IssueContents;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The table of contents. */
final readonly class IssueContentsController
{
    public function __construct(private IssueContents $contents, private Articles $articles) {}

    public function show(Request $request, Journal $journal, Issue $issue): IssueContentsResource
    {
        $forEditors = $request->user()->can('viewFuture', [Issue::class, $journal]);

        return new IssueContentsResource(
            $issue->setRelation('journal', $journal),
            $this->contents->of($issue, scheduled: $forEditors, with: ['contributors', 'submission']),
            hasCustomOrder: $issue->customSectionOrder()->exists(),
            forEditors: $forEditors,
        );
    }

    /** The order of sections and articles. An article can also be named below another section. */
    public function update(ArrangeIssueRequest $request, Journal $journal, Issue $issue, ArrangeIssue $arrange): IssueContentsResource
    {
        $arrange->handle($issue->setRelation('journal', $journal), $request->validated('sections'), $request->user());

        return $this->show($request, $journal, $issue);
    }

    /** The sections follow the order of the journal again. */
    public function resetSections(Journal $journal, Issue $issue, ArrangeIssue $arrange): Response
    {
        $arrange->resetSections($issue);

        return response()->noContent();
    }

    /** Whether everybody can read an article of an issue for subscribers. */
    public function updateArticle(UpdateIssueArticleRequest $request, Journal $journal, Issue $issue, Submission $submission, MarkPublicationChanged $changed): IssueContentsResource
    {
        $article = $this->articles->inIssues()
            ->where('issue_id', $issue->id)
            ->where('submission_id', $submission->id)
            ->firstOrFail();
        $article->access_status = $request->access();

        if ($article->isDirty()) {
            $changed->handle($article, $request->user(), isMetadata: false);
        }

        return $this->show($request, $journal, $issue);
    }

    /** Out of the issue with all its versions, which are not published any more. */
    public function destroyArticle(Request $request, Journal $journal, Issue $issue, Submission $submission, RemoveFromIssue $remove): Response
    {
        $publications = $submission->publications()->where('issue_id', $issue->id)->orderBy('publication_id')->get();
        abort_if($publications->isEmpty(), 404);

        DB::transaction(fn () => $publications->each(
            fn (Publication $publication) => $remove->handle($publication->setRelation('submission', $submission)->setRelation('issue', $issue), $request->user()),
        ));

        return response()->noContent();
    }
}
