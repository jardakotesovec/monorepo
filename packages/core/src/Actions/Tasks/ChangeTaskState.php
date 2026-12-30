<?php

namespace Pkp\Core\Actions\Tasks;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Enums\EditorialTaskStatus;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Tasks\TaskHistory;

/** A task is started and then closed, a discussion only closed. Both can be opened again. */
final readonly class ChangeTaskState
{
    public function __construct(private TaskHistory $history, private Notifier $notifier) {}

    public function start(EditorialTask $task, User $actor): void
    {
        if ($task->status() !== EditorialTaskStatus::Pending) {
            throw new StateConflict('task_started', __('submission.task.notPending'));
        }

        if ($task->participants()->where('is_responsible', true)->doesntExist()) {
            throw new StateConflict('nobody_responsible', __('submission.task.validation.error.participant.responsible'));
        }

        $this->change($task, ['date_started' => now(), 'started_by' => $actor->id], TaskLogEvent::Started, $actor);
    }

    /** Replies are possible afterwards as well. */
    public function close(EditorialTask $task, User $actor): void
    {
        if ($task->closed) {
            throw new StateConflict('task_closed', __('submission.task.closed'));
        }

        DB::transaction(function () use ($task, $actor) {
            $this->change($task, ['closed' => true, 'date_closed' => now()], TaskLogEvent::Closed, $actor);
            $this->notifier->clear($task);
        });
    }

    public function reopen(EditorialTask $task, User $actor): void
    {
        if (! $task->closed) {
            throw new StateConflict('task_open', __('submission.task.notClosed'));
        }

        $this->change($task, ['closed' => false, 'date_closed' => null], TaskLogEvent::Opened, $actor);
    }

    /** @param array<string, mixed> $values */
    private function change(EditorialTask $task, array $values, TaskLogEvent $event, User $actor): void
    {
        DB::transaction(function () use ($task, $values, $event, $actor) {
            $task->update($values);
            $this->history->record($task, $event, $actor);
        });
    }
}
