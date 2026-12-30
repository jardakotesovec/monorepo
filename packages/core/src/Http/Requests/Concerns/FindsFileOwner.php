<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Files\FileOwners;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;

/** For requests that name what files are attached to by its id, e.g. `reviewRoundId`. */
trait FindsFileOwner
{
    /** Null if files of the stage are attached to nothing, or if it was not named or is not of this submission. */
    protected function findOwner(?FileStage $stage): ?Model
    {
        $class = $stage?->ownerClass();
        $id = filter_var($this->input((string) array_search($class, FileOwners::all(), true)), FILTER_VALIDATE_INT);
        $submission = $this->route('submission');

        if ($class === null || $id === false || ! $submission instanceof Submission) {
            return null;
        }

        // Most requests only ask whether there is one, so its settings are loaded when one is read.
        $owners = $class::query()->without('settingRows');

        return $class === ApplicationDefinition::current()->representation()
            ? $owners->whereRelation('publication', 'submission_id', $submission->id)->find($id)
            : $owners->where('submission_id', $submission->id)->find($id);
    }
}
