<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\ContextPermission;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Who works on a submission. An editor cannot change the own assignment nor
 * that of a manager. One who can only recommend decisions cannot change those
 * of other editors either.
 */
final class StageAssignmentPolicy
{
    public function viewAny(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(SubmissionPermission::ViewParticipants);
    }

    public function create(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(SubmissionPermission::ManageParticipants);
    }

    public function update(User $user, StageAssignment $assignment): bool
    {
        $access = $user->accessTo($assignment->submission);

        if ($assignment->userGroup->role_id === Role::Author && ! $access->has(SubmissionPermission::ViewAuthorIdentity)) {
            return false;
        }

        return $access->has(SubmissionPermission::ManageParticipants) && ($this->isManager($user, $assignment->submission) || (
            $assignment->user_id !== $user->id
            && $assignment->userGroup->role_id !== Role::Manager
            && (! $assignment->userGroup->role_id->decides() || $access->has(SubmissionPermission::Decide))
        ));
    }

    /** Nobody stops being the author by themselves: they would be shown who reviewed it. */
    public function delete(User $user, StageAssignment $assignment): bool
    {
        return $this->update($user, $assignment)
            && ! ($assignment->user_id === $user->id && $assignment->userGroup->role_id === Role::Author);
    }

    /** Say whether an editor can only recommend decisions. */
    public function limitDecisions(User $user, Submission $submission): bool
    {
        return $this->create($user, $submission) && $user->accessTo($submission)->has(SubmissionPermission::Decide);
    }

    /** Take on another role. Whoever wrote or reviews it has to be asked by somebody else. */
    public function assignOneself(User $user, Submission $submission): bool
    {
        return $this->create($user, $submission) && $this->isManager($user, $submission) && ! $user->accessTo($submission)->hasStake;
    }

    private function isManager(User $user, Submission $submission): bool
    {
        return $user->accessIn($submission->context_id)->has(ContextPermission::AccessAllSubmissions);
    }
}
