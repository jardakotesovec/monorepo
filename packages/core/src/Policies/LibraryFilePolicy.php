<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\LibraryFile;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * The library of a context is for everybody who works with a submission, also
 * the authors, and is kept by its managers. The library of a submission is
 * shared with its authors, who can add to it. Nobody knows who uploaded a file,
 * so only the editorial team changes and deletes them.
 */
final class LibraryFilePolicy
{
    public function viewAny(User $user, Context|Submission $owner): bool
    {
        return $owner instanceof Submission
            ? $user->accessTo($owner)->isAuthor() || $user->accessTo($owner)->has(SubmissionPermission::ManageLibrary)
            : $user->can('useEditorialTools', $owner) || $this->hasSubmission($user, $owner);
    }

    public function view(User $user, LibraryFile $file): bool
    {
        return $file->submission_id === null
            ? $file->public_access || $this->viewAny($user, $file->context)
            : $this->viewAny($user, $file->submission);
    }

    public function create(User $user, Context|Submission $owner): bool
    {
        return $owner instanceof Submission ? $this->viewAny($user, $owner) : $user->can('manageSettings', $owner);
    }

    public function update(User $user, LibraryFile $file): bool
    {
        return $file->submission_id !== null
            ? $user->accessTo($file->submission)->has(SubmissionPermission::ManageLibrary)
            : $user->can('manageSettings', $file->context);
    }

    public function delete(User $user, LibraryFile $file): bool
    {
        return $this->update($user, $file);
    }

    /** Is author of a submission now. The role alone is not enough: anybody can register with it. */
    private function hasSubmission(User $user, Context $context): bool
    {
        return $user->accessIn($context)->hasRole(Role::Author)
            && $user->stageAssignments()->whereRelation('submission', 'context_id', $context->id)->exists();
    }
}
