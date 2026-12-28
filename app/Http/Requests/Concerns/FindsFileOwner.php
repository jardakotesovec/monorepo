<?php

namespace App\Http\Requests\Concerns;

use App\Enums\FileStage;
use App\Models\Galley;
use App\Models\Model;
use App\Models\Publication;
use App\Models\ReviewAssignment;
use App\Models\ReviewRound;
use App\Models\Submission;
use App\Models\SubmissionFile;

/** For requests that name what files are attached to by its id, e.g. `reviewRoundId`. */
trait FindsFileOwner
{
    private const array OWNERS = [
        'reviewRoundId' => ReviewRound::class,
        'reviewAssignmentId' => ReviewAssignment::class,
        'galleyId' => Galley::class,
        'publicationId' => Publication::class,
        'parentFileId' => SubmissionFile::class,
    ];

    /** Null if files of the stage are attached to nothing, or if it was not named or is not of this submission. */
    protected function findOwner(?FileStage $stage): ?Model
    {
        $class = $stage?->ownerClass();
        $id = filter_var($this->input((string) array_search($class, self::OWNERS, true)), FILTER_VALIDATE_INT);
        $submission = $this->route('submission');

        if ($class === null || $id === false || ! $submission instanceof Submission) {
            return null;
        }

        // Most requests only ask whether there is one, so its settings are loaded when one is read.
        $owners = $class::query()->without('settingRows');

        return $class === Galley::class
            ? $owners->whereRelation('publication', 'submission_id', $submission->id)->find($id)
            : $owners->where('submission_id', $submission->id)->find($id);
    }
}
