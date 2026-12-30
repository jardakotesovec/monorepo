<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Submissions\UpdateCurrentPublication;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\VersionNumbers;

/** Says what a version is, e.g. a version of record, and gives it the next number of its kind. */
final readonly class NumberVersion
{
    use LocksSubmission;

    public function __construct(
        private VersionNumbers $numbers,
        private UpdateCurrentPublication $updateCurrent,
        private MarkPublicationChanged $mark,
    ) {}

    public function handle(Publication $publication, VersionStage $stage, bool $isMinor, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $stage, $isMinor, $actor) {
            $submission = $this->lockVersions($publication);

            $this->fill($publication, $submission, $stage, $isMinor);

            if ($publication->isDirty()) {
                $publication->save();
                $this->updateCurrent->handle($submission);
                $this->mark->handle($publication, $actor);
            }
        });
    }

    /** Without saving it. Needs the lock on the versions of the submission. */
    public function fill(Publication $publication, Submission $submission, VersionStage $stage, bool $isMinor): void
    {
        // Readers cite the number.
        if ($publication->status->isLocked()) {
            throw new StateConflict('unpublish_first', __('editor.submission.workflowDecision.published'));
        }

        $publication->fill($this->numbers->next($submission, $stage, $isMinor, except: $publication));
    }
}
