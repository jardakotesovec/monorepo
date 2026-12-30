<?php

namespace Pkp\Core\Actions\Tasks;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Tasks\TaskHistory;

/** Takes somebody who does not work on a submission any more off its tasks and discussions. */
final readonly class LeaveTasks
{
    public function __construct(private TaskHistory $history, private Notifier $notifier) {}

    /** @param list<WorkflowStage>|null $stages null for all */
    public function handle(Submission $submission, User $user, ?User $actor, ?array $stages = null): void
    {
        $submission->tasks()
            ->when($stages !== null, fn (Builder $tasks) => $tasks->whereIn('stage_id', $stages))
            ->whereHas('participants', fn (Builder $participants) => $participants->where('user_id', $user->id))
            ->get()
            ->each(function (EditorialTask $task) use ($submission, $user, $actor) {
                $task->setRelation('submission', $submission);
                $task->participants()->where('user_id', $user->id)->delete();
                $this->notifier->clear($task, user: $user);
                $this->history->recordPeople($task, TaskLogEvent::ParticipantsRemoved, $actor, collect([$user]));
            });
    }
}
