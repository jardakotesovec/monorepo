<?php

namespace Pkp\Core\Usage;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Site;

/**
 * Adds up places and COUNTER numbers by month, for reports. Those of the days
 * are only kept until the month after, unless the site wants them.
 */
final readonly class MonthlyUsage
{
    /** Without their endings, _daily and _monthly. */
    private const array TABLES = ['metrics_counter_submission', 'metrics_counter_submission_institution', 'metrics_submission_geo'];

    public function __construct(private UsageTables $tables) {}

    /** @param string $month YYYYMM */
    public function compile(string $month, bool $deleteDays): void
    {
        DB::transaction(function () use ($month, $deleteDays) {
            foreach (self::TABLES as $table) {
                [$by, $metrics] = $this->columns($table);
                $query = $this->days($table, $month)->groupBy($by)->select($by);

                foreach ($metrics as $metric) {
                    $query->selectRaw("sum($metric)");
                }

                DB::table("{$table}_monthly")->where('month', (int) $month)->delete();
                DB::table("{$table}_monthly")->insertUsing([...$by, ...$metrics, 'month'], $query->selectRaw((string) (int) $month));

                if ($deleteDays) {
                    $this->days($table, $month)->delete();
                }
            }
        });
    }

    /** @return list<string> months whose days are no longer needed */
    public function finishedMonths(): array
    {
        if (Site::current()->keep_daily_usage_stats) {
            return [];
        }

        return collect(self::TABLES)
            ->flatMap(fn (string $table) => DB::table("{$table}_daily")->where('date', '<', self::oldestWithDays())->distinct()->pluck('date'))
            ->map(fn (string $date) => CarbonImmutable::parse($date)->format('Ym'))
            ->unique()->sort()->values()->all();
    }

    /** Whether the days of this month are gone. Counting one of them again would leave the month with this day only. */
    public function isClosed(CarbonImmutable $day): bool
    {
        if (Site::current()->keep_daily_usage_stats || $day->isSameMonth(self::oldestWithDays()) || $day->isAfter(self::oldestWithDays())) {
            return false;
        }

        $month = $day->format('Ym');

        return array_any(
            self::TABLES,
            fn (string $table) => DB::table("{$table}_monthly")->where('month', (int) $month)->exists() && ! $this->days($table, $month)->exists(),
        );
    }

    /** @return array{list<string>, list<string>} those that tell its rows apart, and those to add up */
    private function columns(string $table): array
    {
        $counter = array_keys($this->tables->counterColumns());

        return match ($table) {
            'metrics_counter_submission' => [['context_id', 'submission_id'], $counter],
            'metrics_counter_submission_institution' => [['context_id', 'submission_id', 'institution_id'], $counter],
            default => [['context_id', 'submission_id', 'country', 'region', 'city'], ['metric', 'metric_unique']],
        };
    }

    private static function oldestWithDays(): CarbonImmutable
    {
        return CarbonImmutable::today()->startOfMonth()->subMonth();
    }

    private function days(string $table, string $month): Builder
    {
        $first = CarbonImmutable::createFromFormat('!Ym', $month);

        return DB::table("{$table}_daily")->whereBetween('date', [$first->toDateString(), $first->endOfMonth()->toDateString()]);
    }
}
