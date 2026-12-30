<?php

namespace Pkp\Core\Http\Requests\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rule;
use Pkp\Core\Application\ApplicationDefinition;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Section;
use Pkp\Core\Models\Submission;
use Pkp\Core\Queries\FurtherFilters;
use Pkp\Core\Queries\SubmissionFilters;

/** Lists of submissions that can be narrowed by what SubmissionFilters knows. */
trait FiltersSubmissions
{
    /** @return array<string, list<mixed>> */
    protected function filterRules(Context $context): array
    {
        return [...$this->commonFilterRules($context), ...$this->pluginFilterRules($context)];
    }

    /** @return array<string, list<mixed>> */
    protected function commonFilterRules(Context $context): array
    {
        $ids = fn (string $model, string $column, string $owner) => ['integer', 'distinct', Rule::exists($model, $column)->where($owner, $context->id)];

        return [
            'sectionIds' => ['array', 'max:100'],
            'sectionIds.*' => $ids(Section::class, Section::keyName(), ApplicationDefinition::current()->section()->contextKey),
            'categoryIds' => ['array', 'max:100'],
            'categoryIds.*' => $ids(Category::class, 'category_id', 'context_id'),
            ...app(FurtherFilters::class)->rules($context),
            // At least so many days without any activity.
            'daysInactive' => ['nullable', 'integer', 'min:1', 'max:3650'],
        ];
    }

    /** @return array<string, list<mixed>> */
    private function pluginFilterRules(Context $context): array
    {
        $rules = [];

        foreach (SubmissionFilters::ofPlugins() as $name => $filter) {
            if ($options = $filter->options($this->user(), $context)) {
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
                $this->safe()->only(['sectionIds', 'categoryIds', 'editorIds', ...array_keys(app(FurtherFilters::class)->rules($this->route('context')))]),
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
