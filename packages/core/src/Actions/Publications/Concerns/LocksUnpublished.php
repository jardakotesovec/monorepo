<?php

namespace Pkp\Core\Actions\Publications\Concerns;

use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** For actions that bring a version towards its readers. */
trait LocksUnpublished
{
    use LocksSubmission;

    /** Loads the version again. What an action sets before this is lost. */
    protected function lockUnpublished(Publication $publication): Submission
    {
        $submission = $this->lockVersions($publication);

        return match (true) {
            $submission->isDraft() => throw new StateConflict('submission_incomplete', __('editor.submission.workflowDecision.incomplete')),
            $submission->status === SubmissionStatus::Declined => throw new StateConflict('submission_declined', __('publication.required.declined')),
            $publication->isPublished() => throw new StateConflict('already_published', __('api.publication.403.alreadyPublished')),
            default => $submission,
        };
    }
}
