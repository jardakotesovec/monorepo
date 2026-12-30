<?php

namespace App\Http\Controllers\Api;

use App\Actions\Issues\ClearIdentifiersOfArticles;
use App\Http\Resources\IssueDoisResource;
use App\Models\Issue;
use App\Queries\IssueDois;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Dois\DoiInventory;
use Pkp\Core\Dois\DoiSettings;
use Pkp\Core\Http\Requests\ListDoisRequest;
use Pkp\Core\Identifiers\PublicIdentifiers;
use Pkp\Core\Models\Context as Journal;

/** What DOIs and other identifiers have to do with issues. The rest is in the DoiController and the IdentifierController of the core. */
final readonly class IssueDoiController
{
    /** Issues with their DOIs, the newest first. */
    public function index(ListDoisRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $settings = new DoiSettings($journal);
        $inventory = new DoiInventory($settings);
        $issues = new IssueDois($settings, $request->filter(), array_map(intval(...), $request->validated('issueIds', [])), $request->validated('search'));

        return IssueDoisResource::collection($issues->paginate($request->perPage())->through(fn (Issue $issue) => new IssueDoisResource($issue, $inventory)));
    }

    /** Take an identifier away from the articles of an issue. */
    public function clearIdentifiers(Journal $journal, string $identifier, Issue $issue, PublicIdentifiers $identifiers, ClearIdentifiersOfArticles $clear): Response
    {
        $clear->handle($identifiers->find($identifier) ?? abort(404), $issue);

        return response()->noContent();
    }
}
