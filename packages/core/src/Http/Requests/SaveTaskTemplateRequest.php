<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Pkp\Core\Enums\EditorialTaskType;
use Pkp\Core\Enums\TaskDueInterval;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\EditorialTaskTemplate;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Support\CurrentContext;

final class SaveTaskTemplateRequest extends ApiRequest
{
    protected const array ATTRIBUTES = ['isAddedAutomatically' => 'include'];

    public function rules(CurrentContext $context): array
    {
        /** @var EditorialTaskTemplate|null $template */
        $template = $this->route('taskTemplate');
        $presence = $template ? 'filled' : 'required';
        $isTask = ($this->enumCase(EditorialTaskType::class, $this->input('type')) ?? $template?->type) === EditorialTaskType::Task;
        $stage = $this->enumCase(WorkflowStage::class, $this->input('stage')) ?? $template?->stage_id;

        return [
            ...$this->fieldRules(EditorialTaskTemplate::class),
            'type' => [$presence, $this->enumRule(EditorialTaskType::class)],
            'stage' => [$presence, $this->enumRule(WorkflowStage::configurable())],
            // Time for a task, from the day it is made.
            'dueInterval' => [
                Rule::requiredIf($isTask && $template?->due_interval === null), Rule::prohibitedIf(! $isTask),
                $isTask ? 'filled' : 'nullable', $this->enumRule(TaskDueInterval::class),
            ],
            // Make the task by itself when a submission reaches the stage.
            'isAddedAutomatically' => ['boolean'],
            // Null: everybody can use it.
            'userGroupIds' => ['nullable', 'array', 'min:1'],
            'userGroupIds.*' => ['integer', 'distinct', Rule::exists(UserGroup::class, 'user_group_id')
                ->where('context_id', $context->id())
                ->where(fn (Builder $groups) => $groups->whereIn('user_group_id', fn (Builder $stages) => $stages
                    ->select('user_group_id')->from('user_group_stage')->where('stage_id', $stage?->value)))],
        ];
    }

    public function changes(): array
    {
        $changes = parent::changes();

        foreach (['type' => EditorialTaskType::class, 'stage' => WorkflowStage::class, 'due_interval' => TaskDueInterval::class] as $name => $enum) {
            if (isset($changes[$name])) {
                $changes[$name] = $this->enumCase($enum, $changes[$name]);
            }
        }

        if (isset($changes['stage'])) {
            $changes['stage_id'] = $changes['stage'];
        }

        if (($changes['type'] ?? null) === EditorialTaskType::Discussion) {
            $changes['due_interval'] = null;
        }

        if (array_key_exists('user_group_ids', $changes)) {
            $changes['restrict_to_user_groups'] = $changes['user_group_ids'] !== null;
        }

        return Arr::except($changes, ['stage', 'user_group_ids']);
    }

    /** @return list<int>|null null if they stay */
    public function userGroupIds(): ?array
    {
        return $this->has('userGroupIds') ? $this->validated('userGroupIds') ?? [] : null;
    }
}
