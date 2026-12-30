<?php

namespace Pkp\Core\Listeners;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Actions\Tasks\CreateTask;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\SubmissionStageChanged;
use Pkp\Core\Events\SubmissionSubmitted;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\Submission;
use Pkp\Core\Support\Localized;
use Pkp\Core\Tasks\TaskInput;

/** Makes the tasks and discussions that a context wants in every submission, once in each. Nobody takes part in them yet. */
final readonly class CreateTasksOfStage
{
    public function __construct(private CreateTask $create) {}

    public function handleSubmissionSubmitted(SubmissionSubmitted $event): void
    {
        $this->create($event->submission);
    }

    public function handleSubmissionStageChanged(SubmissionStageChanged $event): void
    {
        $this->create($event->submission);
    }

    private function create(Submission $submission): void
    {
        if ($submission->stage_id === WorkflowStage::Done) {
            return;
        }

        $locale = $submission->context->primary_locale;
        $text = fn (Localized $value) => (string) ($value->in($locale) ?: $value->best());

        $submission->context->taskTemplates()
            ->where('include', true)
            ->where('stage_id', $submission->stage_id)
            ->whereDoesntHave('tasks', fn (Builder $tasks) => $tasks->whereBelongsTo($submission))
            ->orderBy('edit_task_template_id')
            ->get()
            ->each(fn (EditorialTaskTemplate $template) => $this->create->handle($submission, $submission->stage_id, new TaskInput(
                title: $text($template->title),
                text: $text($template->description),
                type: $template->type,
                dueDate: $template->due_interval ? today()->add($template->due_interval->interval()) : null,
                templateId: $template->id,
            ), null, notify: false));
    }
}
