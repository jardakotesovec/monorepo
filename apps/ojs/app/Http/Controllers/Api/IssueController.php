<?php

namespace App\Http\Controllers\Api;

use App\Actions\Issues\DeleteIssue;
use App\Actions\Issues\PublishIssue;
use App\Actions\Issues\SaveIssue;
use App\Actions\Issues\UnpublishIssue;
use App\Http\Requests\ListIssuesRequest;
use App\Http\Requests\PublishIssueRequest;
use App\Http\Requests\SaveIssueRequest;
use App\Http\Resources\IssueResource;
use App\Models\Issue;
use App\Queries\IssueList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\OrderRequest;
use Pkp\Core\Models\Context as Journal;

/** Issues, to come and published. */
final readonly class IssueController
{
    public function __construct(private IssueList $issues) {}

    /** Back issues in the order of the journal, future issues with the next one first. */
    public function index(ListIssuesRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $published = $request->user()->can('viewFuture', [Issue::class, $journal]) ? $request->published() : true;
        $issues = $this->issues
            ->of($journal, $published, $request->safe(['volume', 'number', 'year']), $request->validated('search'))
            ->with('doi')
            ->paginate($request->perPage());
        $issues->getCollection()->each->setRelation('context', $journal);

        return IssueResource::collection($issues)->additional(['meta' => ['hasCustomOrder' => $journal->customIssueOrder()->exists()]]);
    }

    public function store(SaveIssueRequest $request, Journal $journal, SaveIssue $save): JsonResponse
    {
        return $this->describe($journal, $save->handle($request->newIssue(), $request->changes(), $request->covers(), $request->user()))
            ->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Issue $issue): IssueResource
    {
        return $this->describe($journal, $issue);
    }

    public function update(SaveIssueRequest $request, Journal $journal, Issue $issue, SaveIssue $save): IssueResource
    {
        return $this->describe($journal, $save->handle($issue, $request->changes(), $request->covers(), $request->user()));
    }

    /** Its articles go back to production and can be put into another issue. */
    public function destroy(Request $request, Journal $journal, Issue $issue, DeleteIssue $delete): Response
    {
        $delete->handle($issue, $request->user());

        return response()->noContent();
    }

    /** With the articles that are scheduled for it. */
    public function publish(PublishIssueRequest $request, Journal $journal, Issue $issue, PublishIssue $publish): IssueResource
    {
        $publish->handle(
            $issue,
            $request->user(),
            makeCurrent: $request->boolean('makeCurrent', true),
            notifyReaders: $request->boolean('notifyReaders'),
        );

        return $this->describe($journal, $issue);
    }

    public function unpublish(Request $request, Journal $journal, Issue $issue, UnpublishIssue $unpublish): IssueResource
    {
        $unpublish->handle($issue, $request->user());

        return $this->describe($journal, $issue);
    }

    public function makeCurrent(Journal $journal, Issue $issue): IssueResource
    {
        if (! $issue->published) {
            throw new StateConflict('issue_not_published', __('editor.issues.notPublished'));
        }

        $journal->update(['current_issue_id' => $issue->id]);

        return $this->describe($journal, $issue);
    }

    /** The back issues as readers see them. Issues that are not named come before the others. */
    public function order(OrderRequest $request, Journal $journal): Response
    {
        $ids = $request->ids();

        if ($journal->issues()->published()->whereKey($ids)->count() !== count($ids)) {
            throw StateConflict::listChanged();
        }

        $journal->customIssueOrder()->sync(array_map(fn (int $position) => ['seq' => $position], array_flip($ids)));

        return response()->noContent();
    }

    /** The newest first again. */
    public function resetOrder(Journal $journal): Response
    {
        $journal->customIssueOrder()->detach();

        return response()->noContent();
    }

    private function describe(Journal $journal, Issue $issue): IssueResource
    {
        $issue = $this->issues->of($journal, null)->with('doi')->findOrFail($issue->id);

        return new IssueResource($issue->setRelation('context', $journal->refresh()));
    }
}
