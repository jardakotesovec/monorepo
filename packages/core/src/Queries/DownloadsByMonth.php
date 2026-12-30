<?php

namespace Pkp\Core\Queries;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Pkp\Core\Enums\WorkView;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionMetric;

/** How often the files of a work were downloaded, for its readers. The numbers change once a night. */
final class DownloadsByMonth
{
    private const int HOURS = 6;

    /**
     * @param  CarbonImmutable  $since  the day on which it was published
     * @return array<string, int> by month, e.g. 2026-01, without those that have none
     */
    public function of(Submission $submission, CarbonImmutable $since): array
    {
        return Cache::remember("downloads-$submission->id-{$since->toDateString()}", now()->addHours(self::HOURS), fn () => SubmissionMetric::query()->toBase()
            ->where('submission_id', $submission->id)
            ->where('assoc_type', WorkView::File)
            ->where('date', '>=', $since->toDateString())
            ->groupByRaw('extract(year from date), extract(month from date)')
            ->selectRaw('extract(year from date) as year, extract(month from date) as month, sum(metric) as total')
            ->get()
            ->mapWithKeys(fn (object $row) => [sprintf('%d-%02d', $row->year, $row->month) => (int) $row->total])
            ->all());
    }
}
