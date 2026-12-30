<?php

namespace App\Queries;

use App\Enums\UsageType;
use App\Usage\ArticleUsageNumbers;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Cache;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionMetric;

/** The numbers that readers see with an article. They change once a night. */
final class ArticleUsage
{
    private const int HOURS = 6;

    /** @param CarbonImmutable $since the day on which it was published */
    public function of(Submission $submission, CarbonImmutable $since): ArticleUsageNumbers
    {
        [$views, $downloads, $months] = Cache::remember(
            "article-usage-$submission->id-{$since->toDateString()}",
            now()->addHours(self::HOURS),
            fn () => $this->load($submission, $since),
        );

        return new ArticleUsageNumbers($views, $downloads, $this->withoutGaps($months, $since));
    }

    /** @return array{int, int, array<string, int>} */
    private function load(Submission $submission, CarbonImmutable $since): array
    {
        $byMonth = SubmissionMetric::query()->toBase()
            ->where('submission_id', $submission->id)
            ->whereIn('assoc_type', [UsageType::Abstract, UsageType::Galley])
            ->where('date', '>=', $since->toDateString())
            ->groupBy('assoc_type')
            ->groupByRaw('extract(year from date), extract(month from date)')
            ->selectRaw('assoc_type, extract(year from date) as year, extract(month from date) as month, sum(metric) as total')
            ->get()
            ->groupBy('assoc_type');

        $downloads = $byMonth->get(UsageType::Galley->value, collect());

        return [
            (int) $byMonth->get(UsageType::Abstract->value, collect())->sum('total'),
            (int) $downloads->sum('total'),
            $downloads->mapWithKeys(fn (object $row) => [sprintf('%d-%02d', $row->year, $row->month) => (int) $row->total])->sortKeys()->all(),
        ];
    }

    /**
     * @param  array<string, int>  $months
     * @return array<string, int>
     */
    private function withoutGaps(array $months, CarbonImmutable $since): array
    {
        if ($months === []) {
            return [];
        }

        $all = [];

        for ($month = $since->startOfMonth(); $month->isPast(); $month = $month->addMonth()) {
            $all[$month->format('Y-m')] = $months[$month->format('Y-m')] ?? 0;
        }

        return $all;
    }
}
