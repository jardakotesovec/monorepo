<?php

namespace App\Http\Controllers\Api\Me;

use App\Enums\AuthorView;
use App\Http\Requests\Submissions\ListOwnSubmissionsRequest;
use App\Http\Resources\Submissions\OwnSubmissionResource;
use App\Models\Journal;
use App\Queries\OwnSubmissions;
use App\Queries\SubmissionFilters;
use App\Search\SubmissionFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** What the signed-in user has written for the journal. */
final readonly class SubmissionController
{
    public function __construct(private OwnSubmissions $submissions, private SubmissionFinder $finder) {}

    public function index(ListOwnSubmissionsRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $query = $this->submissions->of($request->user(), $journal, $request->view());
        SubmissionFilters::apply($query, $request->filters());
        $this->finder->matchingTitle($query, $journal, $request->validated('search'));
        $request->sort($query, '-lastActivityAt');

        return OwnSubmissionResource::collection($this->submissions->paginate($query, $request->user(), $journal, $request->perPage()));
    }

    /** The lists that there are, with the number of submissions in each. */
    public function views(Request $request, Journal $journal): JsonResponse
    {
        $counts = $this->submissions->counts($request->user(), $journal);

        return response()->json(['data' => array_map(
            fn (AuthorView $view) => ['view' => $view->value, 'label' => $view->label(), /** @var int */ 'count' => $counts[$view->value]],
            AuthorView::cases(),
        )]);
    }
}
