<?php

namespace Pkp\Core\Http\Requests\Statistics;

use Illuminate\Support\Str;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Models\Section;
use Pkp\Core\Queries\FurtherFilters;

final class PublicationStatisticsRequest extends StatisticsRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'search' => ['string', 'max:255'],
            'submissionIds' => ['array', 'list', 'max:100'],
            'submissionIds.*' => ['integer'],
            'sectionIds' => ['array', 'list', 'max:100'],
            'sectionIds.*' => ['integer'],
            ...app(FurtherFilters::class)->rules($this->route('context')),
            'type' => ['in:abstract,file'],
            'sort' => ['in:views,-views'],
        ];
    }

    /** @return array{search?: string, submissionIds?: list<int>, sectionIds?: list<int>, ...<string, mixed>} */
    public function filters(): array
    {
        return $this->safe()->except(['type', 'sort', 'interval', 'startDate', 'endDate', 'page', 'perPage']);
    }

    public function description(): array
    {
        $context = $this->route('context');
        $sections = $context->sections()->get()->map(fn (Section $section) => ['id' => $section->id, 'label' => (string) $section->name()]);
        $choices = [...$sections->isEmpty() ? [] : ['sections' => $sections], ...app(FurtherFilters::class)->options($this->user(), $context)];

        return [
            ...array_map($this->describeChoice(...), array_keys($choices), $choices),
            ...parent::description(),
        ];
    }

    public function type(): WorkView
    {
        return $this->validated('type') === 'file' ? WorkView::File : WorkView::Page;
    }

    /**
     * @param  string  $name  sections, for the filter sectionIds
     * @param  iterable<array{id: int, label: string}>  $options
     * @return array{string, string}
     */
    private function describeChoice(string $name, iterable $options): array
    {
        $one = Str::singular($name);
        // section.sections, issue.issues
        $heading = __("$one.$name");
        $ids = $this->validated("{$one}Ids", []);

        return [$heading, $ids === []
            ? __('stats.downloadReport.allFilters', ['filter' => $heading])
            : collect($options)->whereIn('id', $ids)->implode('label', __('common.commaListSeparator'))];
    }
}
