<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\FileStage;
use Pkp\Core\Models\Model;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/** The rules are in SubmissionFileRules. */
final class SubmissionFilePolicy
{
    /** The list has only files that the user may see. */
    public function viewAny(User $user, Submission $submission): bool
    {
        return ! $user->accessTo($submission)->isNone();
    }

    public function view(User $user, SubmissionFile $file): bool
    {
        return $user->fileRulesFor($file->submission)->canView($file);
    }

    /** What happened to the file, what it was before, and what the editorial team noted about it. */
    public function viewHistory(User $user, SubmissionFile $file): bool
    {
        return $this->view($user, $file) && $user->accessTo($file->submission)->has(SubmissionPermission::ManageNotes);
    }

    /** @param Model|null $owner what the file is attached to, see FileStage::ownerClass() */
    public function create(User $user, Submission $submission, FileStage $stage, ?Model $owner = null): bool
    {
        return $user->fileRulesFor($submission)->canAdd($stage, $owner);
    }

    /** Metadata only. */
    public function update(User $user, SubmissionFile $file): bool
    {
        return $user->fileRulesFor($file->submission)->canUpdate($file);
    }

    /** Upload a new revision. */
    public function revise(User $user, SubmissionFile $file): bool
    {
        return $user->fileRulesFor($file->submission)->canReplace($file);
    }

    public function delete(User $user, SubmissionFile $file): bool
    {
        return $user->fileRulesFor($file->submission)->canReplace($file);
    }

    public function copy(User $user, SubmissionFile $file): bool
    {
        return $user->fileRulesFor($file->submission)->canCopy($file);
    }
}
