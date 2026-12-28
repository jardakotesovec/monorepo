<?php

namespace App\Actions\Tasks;

use App\Enums\EditorialTaskType;
use App\Enums\NotificationType;
use App\Enums\TaskLogEvent;
use App\Enums\WorkflowStage;
use App\Models\EditorialTask;
use App\Models\EditorialTaskTemplate;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\Notifier;
use App\Tasks\TaskHistory;
use App\Tasks\TaskInput;
use App\Tasks\TaskText;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Begins a task or discussion with its first message.
 *
 * Who can take part is checked in SaveTaskRequest, see TaskPeople.
 */
final readonly class CreateTask
{
    public function __construct(private AddMessage $messages, private TaskHistory $history, private Notifier $notifier) {}

    /**
     * @param  User|null  $creator  null if the system does it
     * @param  bool  $notify  false if the participants are told in another way
     */
    public function handle(Submission $submission, WorkflowStage $stage, TaskInput $input, ?User $creator, bool $notify = true): EditorialTask
    {
        return DB::transaction(function () use ($submission, $stage, $input, $creator, $notify) {
            $isTask = $input->type === EditorialTaskType::Task;

            $task = $submission->tasks()->create([
                'stage_id' => $stage,
                'type' => $input->type,
                'title' => $input->title,
                'created_by' => $creator?->id,
                'date_due' => $isTask ? $input->dueDate : null,
                'date_started' => $isTask && $input->isStarted ? now() : null,
                'started_by' => $isTask && $input->isStarted ? $creator?->id : null,
                'edit_task_template_id' => $input->templateId,
                'seq' => 1 + (float) $submission->tasks()->max('seq'),
            ]);
            $task->setRelation('submission', $submission);
            $task->participants()->createMany(array_map(fn (int $id) => [
                'user_id' => $id,
                'is_responsible' => $isTask && $id === $input->responsibleId,
            ], $input->participantIds));

            $people = User::query()->findMany($input->participantIds)->keyBy('user_id');
            $note = $task->notes()->create([
                'user_id' => $creator?->id,
                'contents' => TaskText::fill($input->text, $task, $creator, $people),
                'is_headnote' => true,
            ]);
            $note->setRelation('user', $creator);

            $others = $people->except(array_filter([$creator?->id]));
            $this->history->record($task, TaskLogEvent::Created, $creator);

            if ($creator !== null) {
                $this->messages->attach($task, $note, $input->files, $creator);
            }

            if ($notify) {
                $this->messages->tell($task, $note, $others, NotificationType::NewTask);
            }

            if ($creator !== null && $input->templateId !== null && $creator->accessTo($submission)->isEditorial()) {
                $this->followRequest($submission, EditorialTaskTemplate::query()->findOrFail($input->templateId), $creator, $people);
            }

            return $task;
        });
    }

    /**
     * "Request Copyedit" and the like ask for something, "Galleys Complete" says that it is done.
     *
     * @param  Collection<int, User>  $people
     */
    private function followRequest(Submission $submission, EditorialTaskTemplate $template, User $creator, Collection $people): void
    {
        if ($request = $template->request()) {
            $this->notifier->send($request, $submission->journal, $people->except([$creator->id]), $submission);
        }

        if ($done = $template->completes()) {
            $this->notifier->clear($submission, $done, $creator);
        }
    }
}
