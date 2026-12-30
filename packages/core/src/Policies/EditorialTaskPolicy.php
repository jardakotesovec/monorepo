<?php

namespace Pkp\Core\Policies;

use Illuminate\Auth\Access\Response;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EditorialTaskParticipant;
use Pkp\Core\Models\Note;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Managers see and change all tasks and discussions. Everybody else finds those
 * they take part in, and can change what they have begun or are responsible for.
 */
final class EditorialTaskPolicy
{
    /** Minutes in which one can correct or delete what one has written. */
    public const int CORRECTION_TIME = 60;

    /** The list has only what the user may see. */
    public function viewAny(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(SubmissionPermission::Discuss);
    }

    public function create(User $user, Submission $submission): bool
    {
        return $user->accessTo($submission)->has(SubmissionPermission::Discuss);
    }

    public function view(User $user, EditorialTask $task): bool
    {
        return $this->managesAll($user, $task) || $this->takesPart($user, $task);
    }

    public function update(User $user, EditorialTask $task): bool
    {
        return $this->managesAll($user, $task)
            || ($this->takesPart($user, $task) && ($task->created_by === $user->id || $this->participation($user, $task)?->is_responsible));
    }

    public function delete(User $user, EditorialTask $task): bool
    {
        return $this->update($user, $task);
    }

    /** A task that is done can only be opened again by an editor. */
    public function reopen(User $user, EditorialTask $task): bool
    {
        return $this->update($user, $task) && ($task->type === EditorialTaskType::Discussion || $this->isEditor($user, $task));
    }

    /** Also when it is closed. Who only manages it has to join first. */
    public function reply(User $user, EditorialTask $task): Response
    {
        return match (true) {
            $this->takesPart($user, $task) => Response::allow(),
            $this->managesAll($user, $task) => Response::deny(__('discussion.noAccessToAddMessage')),
            default => Response::deny(),
        };
    }

    /** Change what somebody has written as the first message. */
    public function updateText(User $user, EditorialTask $task): bool
    {
        return $this->update($user, $task)
            && ($this->isEditor($user, $task) || ($task->headnote !== null && $this->isRecentWork($user, $task->headnote)));
    }

    /** The first message goes only with the whole task. */
    public function deleteMessage(User $user, EditorialTask $task, Note $note): bool
    {
        return ! $note->is_headnote
            && $this->view($user, $task)
            && ($this->isEditor($user, $task) || $this->isRecentWork($user, $note));
    }

    private function managesAll(User $user, EditorialTask $task): bool
    {
        return $user->accessTo($task->submission)->has(SubmissionPermission::ManageDiscussions, $task->stage_id);
    }

    private function isEditor(User $user, EditorialTask $task): bool
    {
        return $user->accessTo($task->submission)->has(SubmissionPermission::ManageParticipants, $task->stage_id);
    }

    /** Whoever is off the submission does not read its discussions any more. */
    private function takesPart(User $user, EditorialTask $task): bool
    {
        return $user->accessTo($task->submission)->has(SubmissionPermission::Discuss, $task->stage_id)
            && $this->participation($user, $task) !== null;
    }

    private function participation(User $user, EditorialTask $task): ?EditorialTaskParticipant
    {
        return $task->loadMissing('participants')->participants->firstWhere('user_id', $user->id);
    }

    private function isRecentWork(User $user, Note $note): bool
    {
        return $note->user_id === $user->id && $note->date_created > now()->subMinutes(self::CORRECTION_TIME);
    }
}
