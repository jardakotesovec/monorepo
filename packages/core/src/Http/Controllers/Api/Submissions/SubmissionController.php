<?php

namespace Pkp\Core\Http\Controllers\Api\Submissions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Submissions\ChangeSubmissionLanguage;
use Pkp\Core\Actions\Submissions\DeleteSubmission;
use Pkp\Core\Actions\Submissions\StartSubmission;
use Pkp\Core\Actions\Submissions\UpdateDraft;
use Pkp\Core\Http\Requests\Submissions\ChangeLanguageRequest;
use Pkp\Core\Http\Requests\Submissions\StartSubmissionRequest;
use Pkp\Core\Http\Requests\Submissions\UpdateSubmissionRequest;
use Pkp\Core\Http\Resources\Submissions\StartOptionsResource;
use Pkp\Core\Http\Resources\Submissions\SubmissionResource;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Publications\VersionNumbers;
use Pkp\Core\Queries\SubmissionQuery;
use Pkp\Core\Submissions\StartOptions;
use Pkp\Core\Submissions\StartQuestions;

/** One submission. For lists see submissions, me/submissions and me/reviewAssignments. */
final readonly class SubmissionController
{
    public function __construct(private SubmissionQuery $query) {}

    /** What the user can choose before they start, or why they cannot. */
    public function options(Request $request, Context $context): StartOptionsResource
    {
        return new StartOptionsResource($context, new StartOptions($context, $request->user()));
    }

    public function store(StartSubmissionRequest $request, Context $context, StartSubmission $start): JsonResponse
    {
        $submission = $start->handle(
            $context,
            $request->user(),
            $request->userGroup(),
            $request->section(),
            $request->validated('locale', $context->defaultSubmissionLocale()),
            $request->validated('title') ?? [],
            app(StartQuestions::class)->answers($request),
        );

        return $this->show($request, $context, $submission->fresh())->response()->setStatusCode(201);
    }

    public function show(Request $request, Context $context, Submission $submission): SubmissionResource
    {
        return new SubmissionResource($this->query->complete($submission->setRelation('context', $context), $request->user()));
    }

    public function update(UpdateSubmissionRequest $request, Context $context, Submission $submission, UpdateDraft $update): SubmissionResource
    {
        $update->handle($submission, $request->changes(), $request->answers());

        return $this->show($request, $context, $submission->fresh());
    }

    public function destroy(Request $request, Context $context, Submission $submission, DeleteSubmission $delete): Response
    {
        $delete->handle($submission, $request->user());

        return response()->noContent();
    }

    public function changeLanguage(ChangeLanguageRequest $request, Context $context, Submission $submission, ChangeSubmissionLanguage $change): SubmissionResource
    {
        $change->handle($submission, $request->validated('locale'), $request->texts(), $request->user());

        return $this->show($request, $context, $submission->fresh());
    }

    /** The numbers that a new version could get. */
    public function nextVersions(Context $context, Submission $submission, VersionNumbers $numbers): JsonResponse
    {
        return response()->json(['data' => $numbers->choices($submission)]);
    }
}
