<?php

namespace Pkp\Core\Queries\Statistics;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Pagination\LengthAwarePaginator;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\UsageFileType;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionGeoMetric;
use Pkp\Core\Models\SubmissionMetric;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\SubmissionFilters;
use Pkp\Core\Search\SubmissionFinder;
use Pkp\Core\Usage\Period;

/** How often published works were read. Sections and what else can be chosen are those of the current version. */
final readonly class PublicationStatistics
{
    /** @param array{search?: string, submissionIds?: list<int>, sectionIds?: list<int>, ...<string, mixed>} $filters */
    public function __construct(private Context $context, private User $user, private array $filters) {}

    /** When the first work was published. */
    public function earliestDay(): ?string
    {
        return Publication::query()->toBase()
            ->where('status', PublicationStatus::Published)
            ->whereIn('submission_id', Submission::query()->where('context_id', $this->context->id)->select('submission_id'))
            ->min('date_published');
    }

    /**
     * Works that were read, with the numbers as attributes of the metric.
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
        $isFile = 'assoc_type = '.WorkView::File->value;

        $totals = $this->usage($period)
            ->whereIn('assoc_type', [WorkView::Page, WorkView::File, WorkView::Jats])
            ->select('submission_id')
            ->selectRaw('sum(metric) as total')
            ->selectRaw($views('assoc_type = '.WorkView::Page->value).' as abstract_views')
            ->selectRaw($views($isFile).' as file_views')
            ->selectRaw($views("$isFile and file_type = ".UsageFileType::Pdf->value).' as pdf_views')
            ->selectRaw($views("$isFile and file_type = ".UsageFileType::Html->value).' as html_views')
            ->selectRaw($views('assoc_type = '.WorkView::Jats->value).' as jats_views')
            ->groupBy('submission_id');

        return $this->ofWorks($totals)
            ->orderBy('total', $leastFirst ? 'asc' : 'desc')
            ->orderBy('submission_id')
            ->with('submission.context', 'submission.currentPublication.contributors');
    }

    /** @return array<string, int> views by day */
    public function byDay(Period $period, WorkView $type): array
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

        return $this->ofWorks($totals)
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
            ->where('context_id', $this->context->id)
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
            ->where('context_id', $this->context->id)
            ->during($period->from, $period->to);
    }

    /**
     * Chooses the works after adding up. The other way round MySQL looks up the usage of one work after the
     * other, which took ten times as long with two million rows.
     *
     * @param  Builder<SubmissionMetric>  $totals
     * @return Builder<SubmissionMetric>
     */
    private function ofWorks(Builder $totals): Builder
    {
        return SubmissionMetric::query()
            ->fromSub($totals, 'metrics_submission')
            ->whereIn('submission_id', $this->submissions());
    }

    private function submissions(): QueryBuilder
    {
        $submissions = Submission::query()
            ->where('context_id', $this->context->id)
            ->when($this->filters['submissionIds'] ?? [], fn (Builder $query, array $ids) => $query->whereIn('submission_id', $ids))
            ->whereRelation('currentPublication', 'status', PublicationStatus::Published);
        SubmissionFilters::apply($submissions, $this->filters);

        return new SubmissionFinder()->matching($submissions, $this->context, $this->user, $this->filters['search'] ?? null)->toBase()->select('submissions.submission_id');
    }
}
