<?php

namespace Pkp\Core\Policies;

use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Models\EventLogEntry;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;

/**
 * Notes of the editorial team. Those on a submission are for who may read its
 * history, those on a file for everybody who works with the file. The messages
 * of discussions are notes as well, but follow EditorialTaskPolicy.
 */
final class NotePolicy
{
    public function viewAny(User $user, Submission|SubmissionFile $owner): bool
    {
        return $owner instanceof SubmissionFile
            ? $user->can('viewHistory', $owner)
            : $user->accessTo($owner)->has(SubmissionPermission::ManageNotes) && $user->can('viewAny', [EventLogEntry::class, $owner]);
    }

    public function create(User $user, Submission|SubmissionFile $owner): bool
    {
        return $this->viewAny($user, $owner);
    }

    /** One's own, and as an editor any. */
    public function delete(User $user, Note $note): bool
    {
        $owner = $note->owner;

        return ($owner instanceof Submission || $owner instanceof SubmissionFile)
            && $this->viewAny($user, $owner)
            && ($note->user_id === $user->id || $user
                ->accessTo($owner instanceof SubmissionFile ? $owner->submission : $owner)
                ->has(SubmissionPermission::ManageParticipants));
    }
}
