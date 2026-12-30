<?php

namespace Pkp\Core\Http\Controllers\Api\Submissions;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Actions\Submissions\SubmitSubmission;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Requests\Submissions\SaveForLaterRequest;
use Pkp\Core\Http\Requests\Submissions\SubmitRequest;
use Pkp\Core\Http\Resources\Submissions\SubmissionResource;
use Pkp\Core\Http\Resources\Submissions\WizardResource;
use Pkp\Core\Mail\Submissions\SubmissionSavedForLater;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\SubmissionQuery;
use Pkp\Core\Submissions\AssignedAuthors;
use Pkp\Core\Submissions\StartOptions;
use Pkp\Core\Submissions\SubmissionCheck;
use Pkp\Core\Submissions\WizardSteps;

/** The steps from a draft to a submission. */
final readonly class WizardController
{
    public function __construct(private SubmissionCheck $check, private WizardSteps $steps) {}

    /** The steps, and what is still missing in each. */
    public function show(Request $request, Context $context, Submission $submission): WizardResource
    {
        $this->ensureIsDraft($submission);

        return new WizardResource(
            $submission->setRelation('context', $context),
            $this->steps->of($submission),
            $this->check->problems($submission, $request->user()),
            new StartOptions($context, $request->user())->sections(),
        );
    }

    /** Remember the step, and send the author a link to come back, whoever saves it. */
    public function saveForLater(SaveForLaterRequest $request, Context $context, Submission $submission): WizardResource
    {
        $this->ensureIsDraft($submission);
        $submission->update(['submission_progress' => $request->validated('step'), 'last_modified' => now()]);
        $authors = AssignedAuthors::of($submission);

        foreach ($authors->isEmpty() ? [$request->user()] : $authors as $reader) {
            Mail::to($reader)->send(new SubmissionSavedForLater($submission));
        }

        return $this->show($request, $context, $submission);
    }

    public function submit(SubmitRequest $request, Context $context, Submission $submission, SubmitSubmission $submit, SubmissionQuery $query): SubmissionResource
    {
        $this->ensureIsDraft($submission);
        $problems = $this->check->problems($submission->setRelation('context', $context), $request->user());

        if (! $problems->isEmpty()) {
            throw ValidationException::withMessages($problems->all());
        }

        $submit->handle($submission, $request->user(), $request->boolean('copyrightAgreed'));

        return new SubmissionResource($query->complete($submission->fresh()->setRelation('context', $context), $request->user()));
    }

    private function ensureIsDraft(Submission $submission): void
    {
        if (! $submission->isDraft()) {
            throw new StateConflict('already_submitted', __('submission.alreadySubmitted'));
        }
    }
}
