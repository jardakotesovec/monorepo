<?php

namespace App\Http\Controllers\Api\Submissions;

use App\Actions\Submissions\ChangeSubmissionLanguage;
use App\Actions\Submissions\DeleteSubmission;
use App\Actions\Submissions\StartSubmission;
use App\Actions\Submissions\UpdateDraft;
use App\Http\Requests\Submissions\ChangeLanguageRequest;
use App\Http\Requests\Submissions\StartSubmissionRequest;
use App\Http\Requests\Submissions\UpdateSubmissionRequest;
use App\Http\Resources\Submissions\StartOptionsResource;
use App\Http\Resources\Submissions\SubmissionResource;
use App\Models\Journal;
use App\Models\Submission;
use App\Publications\VersionNumbers;
use App\Queries\SubmissionQuery;
use App\Submissions\StartOptions;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** One submission. For lists see submissions, me/submissions and me/reviewAssignments. */
final readonly class SubmissionController
{
    public function __construct(private SubmissionQuery $query) {}

    /** What the user can choose before they start, or why they cannot. */
    public function options(Request $request, Journal $journal): StartOptionsResource
    {
        return new StartOptionsResource($journal, new StartOptions($journal, $request->user()));
    }

    public function store(StartSubmissionRequest $request, Journal $journal, StartSubmission $start): JsonResponse
    {
        $submission = $start->handle(
            $journal,
            $request->user(),
            $request->userGroup(),
            $request->section(),
            $request->validated('locale', $journal->defaultSubmissionLocale()),
            $request->validated('title') ?? [],
        );

        return $this->show($request, $journal, $submission->fresh())->response()->setStatusCode(201);
    }

    public function show(Request $request, Journal $journal, Submission $submission): SubmissionResource
    {
        return new SubmissionResource($this->query->complete($submission->setRelation('journal', $journal), $request->user()));
    }

    public function update(UpdateSubmissionRequest $request, Journal $journal, Submission $submission, UpdateDraft $update): SubmissionResource
    {
        $update->handle($submission, $request->changes());

        return $this->show($request, $journal, $submission->fresh());
    }

    public function destroy(Request $request, Journal $journal, Submission $submission, DeleteSubmission $delete): Response
    {
        $delete->handle($submission, $request->user());

        return response()->noContent();
    }

    public function changeLanguage(ChangeLanguageRequest $request, Journal $journal, Submission $submission, ChangeSubmissionLanguage $change): SubmissionResource
    {
        $change->handle($submission, $request->validated('locale'), $request->texts(), $request->user());

        return $this->show($request, $journal, $submission->fresh());
    }

    /** The numbers that a new version could get. */
    public function nextVersions(Journal $journal, Submission $submission, VersionNumbers $numbers): JsonResponse
    {
        return response()->json(['data' => $numbers->choices($submission)]);
    }
}
