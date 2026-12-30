<?php

namespace Pkp\Core\Actions\Concerns;

use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** For actions that change the state of a submission or of one of its versions. Call it in the transaction. */
trait LocksSubmission
{
    /** Of two people who act at the same time, the second one finds what the first has done. */
    protected function lock(Submission $submission): void
    {
        Submission::lockRow($submission->id);
        $submission->refresh();
    }

    protected function lockVersions(Publication $publication): Submission
    {
        $submission = $publication->submission()->firstOrFail();
        $this->lock($submission);
        $publication->refresh()->setRelation('submission', $submission);

        return $submission;
    }
}
