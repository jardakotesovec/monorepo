<?php

namespace Pkp\Core\Http\Requests;

use Illuminate\Validation\Rule;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Http\Requests\Concerns\FiltersSubmissions;
use Pkp\Core\ImportExport\Choices;
use Pkp\Core\Models\Context;

/** The filters that Choices::filters() offers. Those that say nothing about what is chosen from have no effect. */
final class ListToolChoicesRequest extends ListRequest
{
    use FiltersSubmissions {
        filters as submissionFilters;
    }

    public function rules(): array
    {
        /** @var Context $context */
        $context = $this->route('context');

        return [
            ...parent::rules(),
            'search' => ['nullable', 'string', 'max:255'],
            ...$this->filterRules($context),
            'stages' => ['array', 'list'],
            'stages.*' => [$this->enumRule(WorkflowStage::class)],
            'userGroupIds' => ['array', 'list', 'max:100'],
            'userGroupIds.*' => ['integer', 'distinct', Rule::exists('user_groups', 'user_group_id')->where('context_id', $context->id)],
        ];
    }

    /**
     * @return array{stages: list<WorkflowStage>, sectionIds?: list<int>, categoryIds?: list<int>, issueIds?: list<int>, daysInactive?: int|null, userGroupIds: list<int>}
     *
     * @see Choices::page()
     */
    public function filters(): array
    {
        return [
            ...$this->submissionFilters(),
            'stages' => array_map(fn (string $name) => $this->enumCase(WorkflowStage::class, $name), $this->validated('stages', [])),
            'userGroupIds' => array_map(intval(...), $this->validated('userGroupIds', [])),
        ];
    }
}
