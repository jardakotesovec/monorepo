<?php

namespace Pkp\Core\Actions\Tasks;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Files\DeleteSubmissionFile;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\TaskLogEvent;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\TemporaryFile;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Tasks\TaskHistory;
use Pkp\Core\Tasks\TaskText;

/** Changes a task or discussion and its first message. New participants get that message, the others are not told. */
final readonly class UpdateTask
{
    public function __construct(
        private AddMessage $messages,
        private DeleteSubmissionFile $deleteFile,
        private TaskHistory $history,
        private Notifier $notifier,
    ) {}

    /**
     * @param  array<string, mixed>  $changes  title, type, date_due
     * @param  bool  $isStarted  begin at once what has been a discussion so far
     * @param  string|null  $text  null if it stays
     * @param  list<int>|null  $participantIds  all who take part from now on, null if they stay
     * @param  int|null  $responsibleId  for a task
     * @param  list<TemporaryFile|SubmissionFile>  $files  to be added to the first message
     * @param  iterable<SubmissionFile>  $removedFiles  of the first message
     */
    public function handle(
        EditorialTask $task,
        User $actor,
        array $changes = [],
        bool $isStarted = false,
        ?string $text = null,
        ?array $participantIds = null,
        ?int $responsibleId = null,
        array $files = [],
        iterable $removedFiles = [],
    ): void {
        if ($task->closed) {
            throw new StateConflict('task_closed', __('submission.task.closed'));
        }

        DB::transaction(function () use ($task, $actor, $changes, $isStarted, $text, $participantIds, $responsibleId, $files, $removedFiles) {
            $dueBefore = $task->date_due;
            $becomesTask = $task->type === EditorialTaskType::Discussion && ($changes['type'] ?? null) === EditorialTaskType::Task;
            $task->update($changes);

            if ($becomesTask) {
                $task->update($isStarted ? ['date_started' => now(), 'started_by' => $actor->id] : []);
                $this->history->record($task, TaskLogEvent::BecameTask, $actor);
            }

            if ($dueBefore !== null && $dueBefore->notEqualTo($task->date_due)) {
                $this->history->record($task, TaskLogEvent::DueDateModified, $actor, ['task_date_due_old' => $dueBefore, 'task_date_due_new' => $task->date_due]);
            }

            $note = $task->headnote()->with('user')->firstOr(fn () => $task->notes()->create(['contents' => '', 'is_headnote' => true, 'user_id' => $actor->id])->setRelation('user', $actor));

            foreach ($removedFiles as $file) {
                $this->deleteFile->handle($file->setRelation('submission', $task->submission), $actor);
                $this->history->record($task, TaskLogEvent::FileRemoved, $actor, ['filename' => $file->name]);
            }

            $added = $participantIds === null ? [] : $this->changeParticipants($task, $participantIds, $actor);
            $this->changeResponsible($task, $responsibleId, $actor);

            // A template that nobody took part in begins to address somebody.
            $people = User::query()->whereIn('user_id', $task->participants()->select('user_id'))->orderBy('user_id')->get()->keyBy('user_id');
            $note->update(['contents' => TaskText::fill($text ?? $note->contents, $task, $note->user, $people)]);

            $this->messages->attach($task, $note, $files, $actor);
            $newcomers = $people->only($added);
            $this->messages->hideNamesFrom($task, $newcomers);
            $this->messages->tell($task, $note, $newcomers->except([$actor->id]), NotificationType::NewTask);
        });
    }

    /**
     * @param  list<int>  $ids
     * @return list<int> those who are new
     */
    private function changeParticipants(EditorialTask $task, array $ids, User $actor): array
    {
        $present = $task->participants()->pluck('user_id');
        $added = collect($ids)->diff($present)->values();
        $removed = User::query()->findMany($present->diff($ids));

        $task->participants()->whereIn('user_id', $removed->modelKeys())->delete();
        $task->participants()->createMany($added->map(fn (int $id) => ['user_id' => $id, 'is_responsible' => false])->all());
        $removed->each(fn (User $user) => $this->notifier->clear($task, user: $user));

        $this->history->recordPeople($task, TaskLogEvent::ParticipantsAdded, $actor, User::query()->findMany($added));
        $this->history->recordPeople($task, TaskLogEvent::ParticipantsRemoved, $actor, $removed);

        return $added->all();
    }

    private function changeResponsible(EditorialTask $task, ?int $responsibleId, User $actor): void
    {
        $before = $task->participants()->where('is_responsible', true)->with('user')->first();

        if ($responsibleId === null || $before?->user_id === $responsibleId) {
            return;
        }

        $task->participants()->update(['is_responsible' => false]);
        $after = $task->participants()->where('user_id', $responsibleId)->with('user')->firstOrFail();
        $after->update(['is_responsible' => true]);

        $this->history->record($task, $before === null ? TaskLogEvent::Assigned : TaskLogEvent::Reassigned, $actor, [
            'task_owner_old_user_id' => $before?->user_id,
            'task_owner_old_username' => $before?->user->username,
            'task_owner_new_user_id' => $after->user_id,
            'task_owner_new_username' => $after->user->username,
        ]);
    }
}
