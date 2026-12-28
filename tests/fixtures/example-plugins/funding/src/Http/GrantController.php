<?php

namespace Funding\Http;

use App\Models\Journal;
use App\Models\Submission;
use App\Queries\EditorialSubmissions;
use Funding\ConfirmGrant;
use Funding\Grant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

/** The grants of a submission. This comment describes them in the document of the API. */
final readonly class GrantController
{
    /** Of all submissions the user works on, the next report first. */
    public function indexOfJournal(ListGrantsRequest $request, Journal $journal): AnonymousResourceCollection
    {
        $submissions = new EditorialSubmissions($request->user(), $journal)->withKnownAuthors();

        return GrantResource::collection(Grant::query()
            ->whereIn('submission_id', $submissions->select('submissions.submission_id'))
            ->when($request->validated('submissionIds'), fn ($grants, array $ids) => $grants->whereIn('submission_id', $ids))
            // Reports that are still to come are the only ones to do something about.
            ->orderByRaw('CASE WHEN report_due_date IS NULL OR report_date IS NOT NULL THEN 1 ELSE 0 END')
            ->orderBy('report_due_date')->orderBy('grant_id')
            ->with('submission.currentPublication')
            ->paginate($request->perPage()));
    }

    public function index(Journal $journal, Submission $submission): AnonymousResourceCollection
    {
        return GrantResource::collection(Grant::of($submission)->orderBy('grant_id')->get());
    }

    public function store(SaveGrantRequest $request, Journal $journal, Submission $submission): GrantResource
    {
        return new GrantResource(Grant::of($submission)->create($request->changes()));
    }

    public function update(SaveGrantRequest $request, Journal $journal, Submission $submission, Grant $grant): GrantResource
    {
        $grant->fill($request->changes());

        // Another date, another reminder.
        if ($grant->isDirty('report_due_date')) {
            $grant->reminded_at = null;
        }

        $grant->save();

        return new GrantResource($grant);
    }

    public function confirm(Request $request, Journal $journal, Submission $submission, Grant $grant, ConfirmGrant $confirm): GrantResource
    {
        $confirm->handle($grant, $request->user());

        return new GrantResource($grant);
    }

    public function destroy(Journal $journal, Submission $submission, Grant $grant): Response
    {
        $grant->delete();

        return response()->noContent();
    }
}
