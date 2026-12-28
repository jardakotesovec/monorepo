<?php

namespace App\Http\Requests\Concerns;

use App\Models\Category;
use App\Models\Issue;
use App\Models\Journal;
use App\Models\Section;
use App\Models\Submission;
use App\Queries\SubmissionFilters;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;

/** Lists of submissions that can be narrowed by what SubmissionFilters knows. */
trait FiltersSubmissions
{
    /** @return array<string, list<mixed>> */
    protected function filterRules(Journal $journal): array
    {
        return [...$this->commonFilterRules($journal), ...$this->pluginFilterRules($journal)];
    }

    /** @return array<string, list<mixed>> */
    protected function commonFilterRules(Journal $journal): array
    {
        $ids = fn (string $model, string $column, string $owner) => ['integer', 'distinct', Rule::exists($model, $column)->where($owner, $journal->id)];

        return [
            'sectionIds' => ['array', 'max:100'],
            'sectionIds.*' => $ids(Section::class, 'section_id', 'journal_id'),
            'categoryIds' => ['array', 'max:100'],
            'categoryIds.*' => $ids(Category::class, 'category_id', 'context_id'),
            'issueIds' => ['array', 'max:100'],
            'issueIds.*' => $ids(Issue::class, 'issue_id', 'journal_id'),
            // At least so many days without any activity.
            'daysInactive' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function pluginFilterRules(Journal $journal): array
    {
        $rules = [];

        foreach (SubmissionFilters::ofPlugins() as $name => $filter) {
            if ($options = $filter->options($this->user(), $journal)) {
                $rules[$name] = ['array', 'list', 'max:100'];
                $rules["$name.*"] = ['string', 'distinct', Rule::in(array_keys($options))];
            }
        }

        return $rules;
    }

    /** @return array{sectionIds?: list<int>, categoryIds?: list<int>, issueIds?: list<int>, editorIds?: list<int>, daysInactive?: int|null, ...<string, mixed>} */
    public function filters(): array
    {
        return [
            ...$this->safe()->only(array_keys(SubmissionFilters::ofPlugins())),
            ...array_map(
                fn (array $ids) => array_map(intval(...), $ids),
                $this->safe()->only(['sectionIds', 'categoryIds', 'issueIds', 'editorIds']),
            ),
            'daysInactive' => $this->filled('daysInactive') ? $this->integer('daysInactive') : null,
        ];
    }

    /** @param Builder<Submission> $submissions */
    public function sort(Builder $submissions, string $default): void
    {
        $sort = $this->validated('sort', $default);
        $direction = str_starts_with($sort, '-') ? 'desc' : 'asc';
        $column = match (ltrim($sort, '-')) {
            'id' => null,
            'submittedAt' => 'date_submitted',
            default => 'date_last_activity',
        };

        $submissions
            ->when($column, fn (Builder $query) => $query->orderBy("submissions.$column", $direction))
            ->orderBy('submissions.submission_id', $direction);
    }
}
