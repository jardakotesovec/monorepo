<?php

namespace App\Http\Controllers\Api\Submissions;

use App\Actions\Submissions\DeleteSubmission;
use App\Enums\EditorialView;
use App\Http\Requests\DeleteDraftsRequest;
use App\Http\Requests\ListEditorialSubmissionsRequest;
use App\Http\Resources\Submissions\EditorialSubmissionResource;
use App\Models\Journal;
use App\Models\Submission;
use App\Queries\EditorialSubmissions;
use App\Search\SubmissionFinder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** The dashboard of editors and assistants. Authors find theirs at me/submissions, reviewers at me/reviewAssignments. */
final class EditorialSubmissionController
{
    public function index(ListEditorialSubmissionsRequest $request, Journal $journal, SubmissionFinder $finder): AnonymousResourceCollection
    {
        $submissions = new EditorialSubmissions($request->user(), $journal);
        $query = $submissions->of($request->view());
        $submissions->filter($query, $request->filters());
        $finder->matching($query, $journal, $request->user(), $request->validated('search'));
        $request->sort($query, '-id');

        return EditorialSubmissionResource::collection($submissions->paginate($query, $request->perPage()));
    }

    /** The lists that there are, with the number of submissions in each. */
    public function views(Request $request, Journal $journal): JsonResponse
    {
        $submissions = new EditorialSubmissions($request->user(), $journal);
        $counts = $submissions->counts();

        return response()->json(['data' => array_map(
            fn (EditorialView $view) => ['view' => $view->value, 'label' => $view->label(), /** @var int */ 'count' => $counts[$view->value]],
            $submissions->views(),
        )]);
    }

    /** Throw away what was never submitted. All or none. */
    public function destroyDrafts(DeleteDraftsRequest $request, Journal $journal, DeleteSubmission $delete): Response
    {
        DB::transaction(fn () => $request->drafts()->each(fn (Submission $submission) => $delete->handle($submission, $request->user())));

        return response()->noContent();
    }
}
