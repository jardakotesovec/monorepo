<?php

namespace App\Queries\Statistics;

use App\Enums\PublicationStatus;
use App\Enums\UsageFileType;
use App\Enums\UsageType;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\SubmissionGeoMetric;
use App\Models\SubmissionMetric;
use App\Models\User;
use App\Search\SubmissionFinder;
use App\Usage\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;

/** How often published articles were read. Sections and issues are those of the current version. */
final readonly class PublicationStatistics
{
    /** @param array{search: string|null, submissionIds: list<int>, sectionIds: list<int>, issueIds: list<int>} $filters */
    public function __construct(private Journal $journal, private User $user, private array $filters) {}

    /** When the first article was published. */
    public function earliestDay(): ?string
    {
        return Publication::query()->toBase()
            ->where('status', PublicationStatus::Published)
            ->whereIn('submission_id', Submission::query()->where('context_id', $this->journal->id)->select('submission_id'))
            ->min('date_published');
    }

    /**
     * Articles that were read, with the numbers as attributes of the metric.
     *
     * @return LengthAwarePaginator<int, SubmissionMetric>
     */
    public function paginate(Period $period, int $perPage, bool $leastFirst = false): LengthAwarePaginator
    {
        return $this->ranking($period, $leastFirst)->paginate($perPage);
    }

    /** @return Builder<SubmissionMetric> */
    public function ranking(Period $period, bool $leastFirst = false): Builder
    {
        $views = fn (string $condition) => "sum(case when $condition then metric else 0 end)";
        $galley = 'assoc_type = '.UsageType::Galley->value;

        $totals = $this->usage($period)
            ->whereIn('assoc_type', [UsageType::Abstract, UsageType::Galley, UsageType::Jats])
            ->select('submission_id')
            ->selectRaw('sum(metric) as total')
            ->selectRaw($views('assoc_type = '.UsageType::Abstract->value).' as abstract_views')
            ->selectRaw($views($galley).' as galley_views')
            ->selectRaw($views("$galley and file_type = ".UsageFileType::Pdf->value).' as pdf_views')
            ->selectRaw($views("$galley and file_type = ".UsageFileType::Html->value).' as html_views')
            ->selectRaw($views('assoc_type = '.UsageType::Jats->value).' as jats_views')
            ->groupBy('submission_id');

        return $this->ofArticles($totals)
            ->orderBy('total', $leastFirst ? 'asc' : 'desc')
            ->orderBy('submission_id')
            ->with('submission.journal', 'submission.currentPublication.contributors');
    }

    /** @return array<string, int> views by day */
    public function byDay(Period $period, UsageType $type): array
    {
        return $this->usage($period)->toBase()
            ->whereIn('submission_id', $this->submissions())
            ->where('assoc_type', $type)
            ->groupBy('date')->selectRaw('date, sum(metric) as views')->pluck('views', 'date')
            ->mapWithKeys(fn (int|string $views, string $date) => [substr($date, 0, 10) => (int) $views])->all();
    }

    /**
     * Files that were opened, the supplementary ones too.
     *
     * @return Builder<SubmissionMetric>
     */
    public function files(Period $period): Builder
    {
        $totals = $this->usage($period)
            ->whereNotNull('submission_file_id')
            ->select('submission_file_id', 'submission_id', 'assoc_type')->selectRaw('sum(metric) as total')
            ->groupBy('submission_file_id', 'submission_id', 'assoc_type');

        return $this->ofArticles($totals)
            ->orderByDesc('total')->orderBy('submission_file_id')
            ->with(['file', 'submission.currentPublication']);
    }

    /**
     * Where the readers were, by whole months.
     *
     * @param  'country'|'region'|'city'  $level
     * @return Builder<SubmissionGeoMetric>
     */
    public function places(Period $period, string $level): Builder
    {
        $columns = match ($level) {
            'country' => ['country'],
            'region' => ['country', 'region'],
            'city' => ['country', 'region', 'city'],
        };

        return SubmissionGeoMetric::query()
            ->where('context_id', $this->journal->id)
            ->during($period->from, $period->to)
            ->whereIn('submission_id', $this->submissions())
            ->select($columns)->selectRaw('sum(metric) as total, sum(metric_unique) as unique_total')
            ->when($level === 'country', fn (Builder $query) => $query->selectRaw("'' as region"))
            ->when($level !== 'city', fn (Builder $query) => $query->selectRaw("'' as city"))
            ->groupBy($columns)
            ->orderByDesc('total')->orderBy('country')->orderBy($level);
    }

    /** @return Builder<SubmissionMetric> */
    private function usage(Period $period): Builder
    {
        return SubmissionMetric::query()
            ->where('context_id', $this->journal->id)
            ->during($period->from, $period->to);
    }

    /**
     * Chooses the articles after adding up. The other way round MySQL looks up the usage of one article after the
     * other, which took ten times as long with two million rows.
     *
     * @param  Builder<SubmissionMetric>  $totals
     * @return Builder<SubmissionMetric>
     */
    private function ofArticles(Builder $totals): Builder
    {
        return SubmissionMetric::query()
            ->fromSub($totals, 'metrics_submission')
            ->whereIn('submission_id', $this->submissions());
    }

    private function submissions(): QueryBuilder
    {
        ['search' => $search, 'submissionIds' => $ids, 'sectionIds' => $sections, 'issueIds' => $issues] = $this->filters;

        $submissions = Submission::query()
            ->where('context_id', $this->journal->id)
            ->when($ids, fn (Builder $query) => $query->whereIn('submission_id', $ids))
            ->whereHas('currentPublication', fn (Builder $query) => $query
                ->where('status', PublicationStatus::Published)
                ->when($sections, fn (Builder $query) => $query->whereIn('section_id', $sections))
                ->when($issues, fn (Builder $query) => $query->whereIn('issue_id', $issues)));

        return new SubmissionFinder()->matching($submissions, $this->journal, $this->user, $search)->toBase()->select('submissions.submission_id');
    }
}
