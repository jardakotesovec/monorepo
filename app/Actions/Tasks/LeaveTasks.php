<?php

namespace App\Actions\Tasks;

use App\Enums\TaskLogEvent;
use App\Enums\WorkflowStage;
use App\Models\EditorialTask;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\Notifier;
use App\Tasks\TaskHistory;
use Illuminate\Database\Eloquent\Builder;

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
