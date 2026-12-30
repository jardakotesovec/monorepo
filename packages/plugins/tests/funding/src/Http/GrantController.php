<?php

namespace Funding\Http;

use Funding\ConfirmGrant;
use Funding\Grant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\EditorialSubmissions;

/** The grants of a submission. This comment describes them in the document of the API. */
final readonly class GrantController
{
    /** Of all submissions the user works on, the next report first. */
    public function indexOfContext(ListGrantsRequest $request, Context $context): AnonymousResourceCollection
    {
        $submissions = new EditorialSubmissions($request->user(), $context)->withKnownAuthors();

        return GrantResource::collection(Grant::query()
            ->whereIn('submission_id', $submissions->select('submissions.submission_id'))
            ->when($request->validated('submissionIds'), fn ($grants, array $ids) => $grants->whereIn('submission_id', $ids))
            // Reports that are still to come are the only ones to do something about.
            ->orderByRaw('CASE WHEN report_due_date IS NULL OR report_date IS NOT NULL THEN 1 ELSE 0 END')
            ->orderBy('report_due_date')->orderBy('grant_id')
            ->with('submission.currentPublication')
            ->paginate($request->perPage()));
    }

    public function index(Context $context, Submission $submission): AnonymousResourceCollection
    {
        return GrantResource::collection(Grant::of($submission)->orderBy('grant_id')->get());
    }

    public function store(SaveGrantRequest $request, Context $context, Submission $submission): GrantResource
    {
        return new GrantResource(Grant::of($submission)->create($request->changes()));
    }

    public function update(SaveGrantRequest $request, Context $context, Submission $submission, Grant $grant): GrantResource
    {
        $grant->fill($request->changes());

        // Another date, another reminder.
        if ($grant->isDirty('report_due_date')) {
            $grant->reminded_at = null;
        }

        $grant->save();

        return new GrantResource($grant);
    }

    public function confirm(Request $request, Context $context, Submission $submission, Grant $grant, ConfirmGrant $confirm): GrantResource
    {
        $confirm->handle($grant, $request->user());

        return new GrantResource($grant);
    }

    public function destroy(Context $context, Submission $submission, Grant $grant): Response
    {
        $grant->delete();

        return response()->noContent();
    }
}
