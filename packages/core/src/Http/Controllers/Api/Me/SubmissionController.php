<?php

namespace Pkp\Core\Http\Controllers\Api\Me;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Enums\AuthorView;
use Pkp\Core\Http\Requests\Submissions\ListOwnSubmissionsRequest;
use Pkp\Core\Http\Resources\Submissions\OwnSubmissionResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Queries\OwnSubmissions;
use Pkp\Core\Queries\SubmissionFilters;
use Pkp\Core\Search\SubmissionFinder;

/** What the signed-in user has written for the context. */
final readonly class SubmissionController
{
    public function __construct(private OwnSubmissions $submissions, private SubmissionFinder $finder) {}

    public function index(ListOwnSubmissionsRequest $request, Context $context): AnonymousResourceCollection
    {
        $query = $this->submissions->of($request->user(), $context, $request->view());
        SubmissionFilters::apply($query, $request->filters());
        $this->finder->matchingTitle($query, $context, $request->validated('search'));
        $request->sort($query, '-lastActivityAt');

        return OwnSubmissionResource::collection($this->submissions->paginate($query, $request->user(), $context, $request->perPage()));
    }

    /** The lists that there are, with the number of submissions in each. */
    public function views(Request $request, Context $context): JsonResponse
    {
        $counts = $this->submissions->counts($request->user(), $context);

        return response()->json(['data' => array_map(
            fn (AuthorView $view) => ['view' => $view->value, 'label' => $view->label(), /** @var int */ 'count' => $counts[$view->value]],
            $this->submissions->views(),
        )]);
    }
}
