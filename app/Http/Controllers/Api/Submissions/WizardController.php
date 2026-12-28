<?php

namespace App\Http\Controllers\Api\Submissions;

use App\Actions\Submissions\SubmitSubmission;
use App\Exceptions\StateConflict;
use App\Http\Requests\Submissions\SaveForLaterRequest;
use App\Http\Requests\Submissions\SubmitRequest;
use App\Http\Resources\Submissions\SubmissionResource;
use App\Http\Resources\Submissions\WizardResource;
use App\Mail\Submissions\SubmissionSavedForLater;
use App\Models\Journal;
use App\Models\Submission;
use App\Queries\SubmissionQuery;
use App\Submissions\AssignedAuthors;
use App\Submissions\StartOptions;
use App\Submissions\SubmissionCheck;
use App\Submissions\WizardSteps;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/** The steps from a draft to a submission. */
final readonly class WizardController
{
    public function __construct(private SubmissionCheck $check, private WizardSteps $steps) {}

    /** The steps, and what is still missing in each. */
    public function show(Request $request, Journal $journal, Submission $submission): WizardResource
    {
        $this->ensureIsDraft($submission);

        return new WizardResource(
            $submission->setRelation('journal', $journal),
            $this->steps->of($submission),
            $this->check->problems($submission, $request->user()),
            new StartOptions($journal, $request->user())->sections(),
        );
    }

    /** Remember the step, and send the author a link to come back, whoever saves it. */
    public function saveForLater(SaveForLaterRequest $request, Journal $journal, Submission $submission): WizardResource
    {
        $this->ensureIsDraft($submission);
        $submission->update(['submission_progress' => $request->validated('step'), 'last_modified' => now()]);
        $authors = AssignedAuthors::of($submission);

        foreach ($authors->isEmpty() ? [$request->user()] : $authors as $reader) {
            Mail::to($reader)->send(new SubmissionSavedForLater($submission));
        }

        return $this->show($request, $journal, $submission);
    }

    public function submit(SubmitRequest $request, Journal $journal, Submission $submission, SubmitSubmission $submit, SubmissionQuery $query): SubmissionResource
    {
        $this->ensureIsDraft($submission);
        $problems = $this->check->problems($submission->setRelation('journal', $journal), $request->user());

        if (! $problems->isEmpty()) {
            throw ValidationException::withMessages($problems->all());
        }

        $submit->handle($submission, $request->user(), $request->boolean('copyrightAgreed'));

        return new SubmissionResource($query->complete($submission->fresh()->setRelation('journal', $journal), $request->user()));
    }

    private function ensureIsDraft(Submission $submission): void
    {
        if (! $submission->isDraft()) {
            throw new StateConflict('already_submitted', __('submission.alreadySubmitted'));
        }
    }
}
