<?php

namespace App\Http\Requests\Statistics;

use App\Enums\UsageType;
use App\Models\Issue;
use App\Models\Section;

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
            'issueIds' => ['array', 'list', 'max:100'],
            'issueIds.*' => ['integer'],
            'type' => ['in:abstract,galley'],
            'sort' => ['in:views,-views'],
        ];
    }

    /** @return array{search: string|null, submissionIds: list<int>, sectionIds: list<int>, issueIds: list<int>} */
    public function filters(): array
    {
        return [
            'search' => $this->validated('search'),
            'submissionIds' => $this->validated('submissionIds', []),
            'sectionIds' => $this->validated('sectionIds', []),
            'issueIds' => $this->validated('issueIds', []),
        ];
    }

    public function description(): array
    {
        $journal = $this->route('journal');
        $chosen = fn (string $heading, array $ids, callable $names) => [$heading, $ids === []
            ? __('stats.downloadReport.allFilters', ['filter' => $heading])
            : $names()->implode(__('common.commaListSeparator'))];

        return [
            $chosen(__('section.sections'), $this->filters()['sectionIds'], fn () => $journal->sections()->whereKey($this->filters()['sectionIds'])->get()
                ->map(fn (Section $section) => (string) $section->title)),
            $chosen(__('issue.issues'), $this->filters()['issueIds'], fn () => $journal->issues()->whereKey($this->filters()['issueIds'])->get()
                ->map(fn (Issue $issue) => $issue->identification())),
            ...parent::description(),
        ];
    }

    public function type(): UsageType
    {
        return $this->validated('type') === 'galley' ? UsageType::Galley : UsageType::Abstract;
    }
}
