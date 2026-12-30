<?php

namespace Pkp\Core\Actions\Submissions;

use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Models\Submission;

/**
 * Stores the status that follows from the versions of a submission. Call it
 * when one of them is published, scheduled or unpublished.
 *
 * Only a final version makes a submission "published", see VersionStage::final(). In a journal, an author's original
 * that is online is still on its way through the workflow.
 */
final readonly class UpdateSubmissionStatus
{
    public function __construct(private UpdateCurrentPublication $updateCurrent) {}

    public function handle(Submission $submission): void
    {
        $states = $submission->publications()->toBase()->where('version_stage', VersionStage::final())->pluck('status');

        $submission->update(['status' => match (true) {
            $submission->status === SubmissionStatus::Declined => SubmissionStatus::Declined,
            $states->contains(PublicationStatus::Published->value) => SubmissionStatus::Published,
            $states->contains(PublicationStatus::Scheduled->value) => SubmissionStatus::Scheduled,
            default => SubmissionStatus::Queued,
        }]);
        $this->updateCurrent->handle($submission);
    }
}
