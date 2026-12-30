<?php

namespace Pkp\Core\Http\Controllers\Api\Submissions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Submissions\DeleteSubmission;
use Pkp\Core\Enums\EditorialView;
use Pkp\Core\Http\Requests\DeleteDraftsRequest;
use Pkp\Core\Http\Requests\ListEditorialSubmissionsRequest;
use Pkp\Core\Http\Resources\Submissions\EditorialSubmissionResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\EditorialSubmissions;
use Pkp\Core\Search\SubmissionFinder;

/** The dashboard of editors and assistants. Authors find theirs at me/submissions, reviewers at me/reviewAssignments. */
final class EditorialSubmissionController
{
    public function index(ListEditorialSubmissionsRequest $request, Context $context, SubmissionFinder $finder): AnonymousResourceCollection
    {
        $submissions = new EditorialSubmissions($request->user(), $context);
        $query = $submissions->of($request->view());
        $submissions->filter($query, $request->filters());
        $finder->matching($query, $context, $request->user(), $request->validated('search'));
        $request->sort($query, '-id');

        return EditorialSubmissionResource::collection($submissions->paginate($query, $request->perPage()));
    }

    /** The lists that there are, with the number of submissions in each. */
    public function views(Request $request, Context $context): JsonResponse
    {
        $submissions = new EditorialSubmissions($request->user(), $context);
        $counts = $submissions->counts();

        return response()->json(['data' => array_map(
            fn (EditorialView $view) => ['view' => $view->value, 'label' => $view->label(), /** @var int */ 'count' => $counts[$view->value]],
            $submissions->views(),
        )]);
    }

    /** Throw away what was never submitted. All or none. */
    public function destroyDrafts(DeleteDraftsRequest $request, Context $context, DeleteSubmission $delete): Response
    {
        DB::transaction(fn () => $request->drafts()->each(fn (Submission $submission) => $delete->handle($submission, $request->user())));

        return response()->noContent();
    }
}
