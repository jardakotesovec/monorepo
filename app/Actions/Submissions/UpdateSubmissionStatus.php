<?php

namespace App\Actions\Submissions;

use App\Enums\PublicationStatus;
use App\Enums\SubmissionStatus;
use App\Enums\VersionStage;
use App\Models\Submission;

/**
 * Stores the status that follows from the versions of a submission. Call it
 * when one of them is published, scheduled or unpublished.
 *
 * Only a version of record makes a submission "published". An author's original
 * that is online is still on its way through the workflow.
 */
final readonly class UpdateSubmissionStatus
{
    public function __construct(private UpdateCurrentPublication $updateCurrent) {}

    public function handle(Submission $submission): void
    {
        $states = $submission->publications()->toBase()->where('version_stage', VersionStage::VersionOfRecord)->pluck('status');

        $submission->update(['status' => match (true) {
            $submission->status === SubmissionStatus::Declined => SubmissionStatus::Declined,
            $states->contains(PublicationStatus::Published->value) => SubmissionStatus::Published,
            $states->contains(PublicationStatus::Scheduled->value) => SubmissionStatus::Scheduled,
            default => SubmissionStatus::Queued,
        }]);
        $this->updateCurrent->handle($submission);
    }
}
