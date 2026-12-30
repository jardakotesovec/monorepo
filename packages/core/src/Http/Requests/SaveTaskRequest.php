<?php

namespace Pkp\Core\Http\Requests;

use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Http\Requests\Concerns\AttachesFiles;
use Pkp\Core\Models\EditorialTask;
use Pkp\Core\Models\EditorialTaskParticipant;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionFile;
use Pkp\Core\Models\User;
use Pkp\Core\Rules\HasText;
use Pkp\Core\Tasks\TaskInput;
use Pkp\Core\Tasks\TaskPeople;

/** A new or changed task or discussion. A discussion can become a task, but not the other way round. */
final class SaveTaskRequest extends ApiRequest
{
    use AttachesFiles;

    public function rules(): array
    {
        $task = $this->task();
        $presence = $task ? 'filled' : 'required';
        $isTask = $this->isTask();
        $wasTask = $task?->type === EditorialTaskType::Task;

        return [
            'stage' => $task ? ['prohibited'] : ['required', $this->enumRule($this->user()->accessTo($this->submission())->stagesWith(SubmissionPermission::Discuss))],
            'type' => [$presence, $this->enumRule($wasTask ? [EditorialTaskType::Task] : EditorialTaskType::class)],
            'title' => [$presence, 'string', 'max:255'],
            'text' => [$presence, 'string', 'max:65535', new HasText, $this->canChangeText(...)],
            'participantIds' => [$presence, 'array'],
            'participantIds.*' => ['integer:strict', 'distinct'],
            // For a task: the participant who has to do it.
            'responsibleId' => [Rule::requiredIf($isTask && ! $wasTask), Rule::prohibitedIf(! $isTask), 'integer:strict'],
            'dueDate' => ['bail', Rule::requiredIf($isTask && ! $wasTask), Rule::prohibitedIf(! $isTask), 'date_format:Y-m-d', $this->isNotOver(...)],
            // A task that is not started waits until somebody does it. Afterwards it is started with an action of its own.
            'isStarted' => [Rule::prohibitedIf(! $isTask || $wasTask), 'boolean'],
            'templateId' => $task ? ['prohibited'] : ['nullable', 'integer', Rule::exists(EditorialTaskTemplate::class, 'edit_task_template_id')->where('context_id', $this->submission()->context_id)],
            ...$this->attachmentRules(),
            // Files of the first message.
            'removedFileIds' => $task ? ['array'] : ['prohibited'],
            'removedFileIds.*' => ['integer:strict', 'distinct', Rule::in($task ? $this->files()->modelKeys() : [])],
        ];
    }

    /** @return list<Closure(Validator): void> */
    public function after(): array
    {
        return [function (Validator $validator) {
            if ($validator->errors()->isEmpty()) {
                foreach ($this->participantErrors() as $attribute => $errors) {
                    foreach ($errors as $error) {
                        $validator->errors()->add($attribute, __($error));
                    }
                }
            }
        }];
    }

    public function stage(): WorkflowStage
    {
        return $this->task()->stage_id ?? $this->enumCase(WorkflowStage::class, $this->input('stage'));
    }

    public function details(): TaskInput
    {
        return new TaskInput(
            title: $this->validated('title'),
            text: $this->validated('text'),
            participantIds: $this->validated('participantIds'),
            type: $this->type(),
            dueDate: $this->dueDate(),
            responsibleId: $this->validated('responsibleId'),
            files: $this->attachments(),
            isStarted: (bool) $this->validated('isStarted'),
            templateId: $this->validated('templateId'),
        );
    }

    /** @return array<string, mixed> arguments of UpdateTask */
    public function changesOfTask(): array
    {
        return [
            'changes' => [
                ...($this->has('title') ? ['title' => $this->validated('title')] : []),
                ...($this->has('type') ? ['type' => $this->type()] : []),
                ...($this->has('dueDate') ? ['date_due' => $this->dueDate()] : []),
            ],
            'isStarted' => (bool) $this->validated('isStarted'),
            'text' => $this->validated('text'),
            'participantIds' => $this->validated('participantIds'),
            'responsibleId' => $this->validated('responsibleId'),
            'files' => $this->attachments(),
            'removedFiles' => $this->files()->whereIn('submission_file_id', $this->validated('removedFileIds', [])),
        ];
    }

    /** @return array<string, list<string>> translation keys */
    private function participantErrors(): array
    {
        $task = $this->task();
        $present = $task ? $task->loadMissing('participants')->participants->pluck('user_id') : collect();
        $ids = $this->has('participantIds') ? collect($this->input('participantIds')) : $present;
        $responsible = $this->input('responsibleId') ?? $task?->participants->first(fn (EditorialTaskParticipant $participant) => $participant->is_responsible)?->user_id;
        $people = new TaskPeople($this->submission(), $this->user());
        $prefix = 'submission.task.validation.error.';

        $errors = $this->isTask() && $responsible !== null && ! $ids->contains($responsible)
            ? ['responsibleId' => [$prefix.'participant.responsible']]
            : [];

        if (! $this->has('participantIds')) {
            return $errors;
        }

        // The same answer for all others, so that nobody can find out who reviews.
        if ($ids->diff($present)->diff($people->candidates($this->stage())->keys())->isNotEmpty()) {
            return [...$errors, 'participantIds' => [$prefix.'assignment.required']];
        }

        $isMissing = [
            'participant.required' => $this->isTask() && $ids->isEmpty(),
            // Of a discussion that all others have left the title can still be changed.
            'participants.required' => ! $this->isTask() && $ids->count() < 2 && ($task === null || $present->diff($ids)->isNotEmpty()),
            'participant.creator' => $this->leavesOutCreator($ids, $present),
        ];
        $missing = array_map(fn (string $key) => $prefix.$key, array_keys(array_filter($isMissing)));
        $missing = $missing ?: array_filter([$people->conflict($ids->merge($task ? TaskPeople::tracesIn($task) : [])->unique())]);

        return $missing === [] ? $errors : [...$errors, 'participantIds' => $missing];
    }

    /**
     * Whoever begins something takes part in it. Managers can arrange things for others.
     *
     * @param  Collection<int, int>  $ids
     * @param  Collection<int, int>  $present
     */
    private function leavesOutCreator(Collection $ids, Collection $present): bool
    {
        $task = $this->task();
        $creator = $task ? $task->loadMissing('creator')->creator : $this->user();

        return $creator instanceof User
            && ! $ids->contains($creator->id)
            && ($task === null || $present->contains($creator->id))
            && ! $creator->accessTo($this->submission())->has(SubmissionPermission::ManageDiscussions);
    }

    private function canChangeText(string $attribute, mixed $value, Closure $fail): void
    {
        $task = $this->task();

        if ($task && $this->user()->cannot('updateText', $task)) {
            $fail($task->headnote?->user_id === $this->user()->id
                ? 'submission.task.validation.error.headnote.editExpired'
                : 'submission.task.validation.error.headnote.author')->translate();
        }
    }

    /** Something else can be changed about a task that is overdue. */
    private function isNotOver(string $attribute, mixed $value, Closure $fail): void
    {
        if (is_string($value) && $value < today()->toDateString() && $value !== $this->task()?->date_due?->toDateString()) {
            $fail('validation.after_or_equal')->translate(['date' => today()->toDateString()]);
        }
    }

    private function isTask(): bool
    {
        return $this->type() === EditorialTaskType::Task;
    }

    private function type(): ?EditorialTaskType
    {
        return $this->has('type') ? $this->enumCase(EditorialTaskType::class, $this->input('type')) : $this->task()?->type;
    }

    private function dueDate(): ?Carbon
    {
        $date = $this->validated('dueDate');

        return $date === null ? null : Carbon::parse($date);
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, SubmissionFile> */
    private function files(): \Illuminate\Database\Eloquent\Collection
    {
        return once(fn () => $this->task()?->loadMissing('headnote')->headnote?->files()->get() ?? new \Illuminate\Database\Eloquent\Collection);
    }

    private function task(): ?EditorialTask
    {
        $task = $this->route('task');

        return $task instanceof EditorialTask ? $task->setRelation('submission', $this->submission()) : null;
    }

    private function submission(): Submission
    {
        /** @var Submission */
        return $this->route('submission');
    }
}
