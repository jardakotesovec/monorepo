<?php

namespace App\Http\Requests;

use App\Enums\WorkflowStage;
use App\Http\Requests\Concerns\FiltersSubmissions;
use App\ImportExport\Choices;
use App\Models\Journal;
use Illuminate\Validation\Rule;

/** The filters that Choices::filters() offers. Those that say nothing about what is chosen from have no effect. */
final class ListToolChoicesRequest extends ListRequest
{
    use FiltersSubmissions {
        filters as submissionFilters;
    }

    public function rules(): array
    {
        /** @var Journal $journal */
        $journal = $this->route('journal');

        return [
            ...parent::rules(),
            'search' => ['nullable', 'string', 'max:255'],
            ...$this->filterRules($journal),
            'stages' => ['array', 'list'],
            'stages.*' => [$this->enumRule(WorkflowStage::class)],
            'userGroupIds' => ['array', 'list', 'max:100'],
            'userGroupIds.*' => ['integer', 'distinct', Rule::exists('user_groups', 'user_group_id')->where('context_id', $journal->id)],
        ];
    }

    /**
     * @return array{stages: list<WorkflowStage>, sectionIds?: list<int>, categoryIds?: list<int>, issueIds?: list<int>, daysInactive?: int|null, userGroupIds: list<int>}
     *
     * @see Choices::of()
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
