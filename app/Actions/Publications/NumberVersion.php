<?php

namespace App\Actions\Publications;

use App\Actions\Concerns\LocksSubmission;
use App\Actions\Submissions\UpdateCurrentPublication;
use App\Enums\VersionStage;
use App\Exceptions\StateConflict;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\User;
use App\Publications\VersionNumbers;
use Illuminate\Support\Facades\DB;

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
