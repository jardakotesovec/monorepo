<?php

namespace Pkp\Core\Usage;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Counts the visits of one log. The visits pass through a table of their own,
 * so that the database can compare them. Counting a log again replaces what it
 * gave before.
 */
final readonly class UsageCounter
{
    private const string VISITS = 'usage_stats_total_temporary_records';

    private const string INSTITUTIONS = 'usage_stats_institution_temporary_records';

    /** COUNTER counts two clicks within less than so many seconds as one, and the second one stays. */
    private const int DOUBLE_CLICK_SECONDS = 30;

    /** The rest is the same in every application. */
    private const array DAILY = ['metrics_counter_submission_daily', 'metrics_counter_submission_institution_daily', 'metrics_submission_geo_daily'];

    public function __construct(private UsageLogReader $reader, private UsageTables $tables) {}

    /** @param string $name of the log. The numbers are stored with it */
    public function count(string $name, string $path, CarbonImmutable $day): void
    {
        $this->forget($name);
        $this->load($name, $path, $day);
        $this->removeDoubleClicks($name);
        DB::transaction(fn () => $this->compile($name, $day));
        $this->forget($name);
    }

    private function load(string $name, string $path, CarbonImmutable $day): void
    {
        foreach ($this->reader->read($path, $day)->chunk(500) as $visits) {
            // What was deleted since has no statistics.
            foreach ($this->tables->references() as $column => [$table, $key]) {
                $known = $this->known($visits->pluck($column)->all(), $table, $key);
                $visits = $visits->filter(fn (array $visit) => $visit[$column] === null || isset($known[$visit[$column]]));
            }

            $institutions = $visits->collect()->flatMap(fn (array $visit, int $line) => array_map(
                fn (int $id) => ['load_id' => $name, 'line_number' => $line, 'institution_id' => $id],
                array_unique($visit['institutions']),
            ))->values();

            DB::table(self::VISITS)->insert($visits->collect()->map(fn (array $visit, int $line) => [
                ...array_diff_key($visit, ['institutions' => true]),
                'canonical_url' => '',
                'load_id' => $name,
                'line_number' => $line,
            ])->values()->all());

            $known = $this->known($institutions->pluck('institution_id')->all(), 'institutions', 'institution_id');
            DB::table(self::INSTITUTIONS)->insert($institutions->filter(fn (array $row) => isset($known[$row['institution_id']]))->values()->all());
        }
    }

    /**
     * @param  array<int|null>  $ids
     * @return array<int, int> those that exist, as keys
     */
    private function known(array $ids, string $table, string $key): array
    {
        $ids = array_values(array_unique(array_filter($ids)));

        return $ids === [] ? [] : DB::table($table)->whereIn($key, $ids)->pluck($key, $key)->all();
    }

    private function removeDoubleClicks(string $name): void
    {
        $about = implode(', ', array_keys($this->tables->references()));
        $next = "lead(date) over (partition by ip, user_agent, assoc_type, $about order by date, line_number)";
        $limit = DB::getDriverName() === 'pgsql'
            ? "date + interval '".self::DOUBLE_CLICK_SECONDS." seconds'"
            : 'date_add(date, interval '.self::DOUBLE_CLICK_SECONDS.' second)';

        // MySQL deletes from a table that it reads only if a query lies between.
        $clicks = DB::table(self::VISITS)->where('load_id', $name)->selectRaw("usage_stats_temp_total_id as id, date, $next as next_date");
        DB::table(self::VISITS)->whereIn('usage_stats_temp_total_id', DB::query()->select('id')
            ->fromSub(DB::query()->fromSub($clicks, 'clicks')->whereRaw("next_date < $limit")->select('id'), 'first_clicks'))
            ->delete();
    }

    private function compile(string $name, CarbonImmutable $day): void
    {
        foreach ([...array_column($this->tables->daily(), 'name'), ...self::DAILY] as $table) {
            // Also what an earlier version has counted under another name.
            DB::table($table)->where('load_id', $name)->orWhere('date', $day->toDateString())->delete();
        }

        foreach ($this->tables->daily() as $table) {
            $this->insert($table->name, $name, $day, $table->by, ['metric' => 'count(*)'], fn (Builder $visits) => $visits->whereIn('assoc_type', array_keys($table->types)));
        }

        $counter = $this->tables->counterColumns();
        $this->insert('metrics_counter_submission_daily', $name, $day, ['context_id', 'submission_id'], $counter, fn (Builder $visits) => $visits->whereNotNull('submission_id'));
        $this->insert('metrics_counter_submission_institution_daily', $name, $day, ['context_id', 'submission_id', 'institution_id'], $counter, fn (Builder $visits) => $visits
            ->whereNotNull('submission_id')
            ->join(self::INSTITUTIONS.' as institutions', fn ($join) => $join
                ->on('institutions.load_id', self::VISITS.'.load_id')
                ->on('institutions.line_number', self::VISITS.'.line_number')));
        $this->insert('metrics_submission_geo_daily', $name, $day, ['context_id', 'submission_id', 'country', 'region', 'city'],
            ['metric' => 'count(*)', 'metric_unique' => 'count(distinct '.UsageTables::VISITOR.')'],
            fn (Builder $visits) => $visits->whereNotNull('submission_id')->where('country', '!=', ''));
    }

    /**
     * @param  list<string>  $by  columns
     * @param  array<string, string>  $metrics  column => SQL
     * @param  callable(Builder): Builder  $filter
     */
    private function insert(string $table, string $name, CarbonImmutable $day, array $by, array $metrics, callable $filter): void
    {
        $query = $filter(DB::table(self::VISITS)->where(self::VISITS.'.load_id', $name))->select($by)->groupBy($by);

        foreach ($metrics as $sql) {
            $query->selectRaw($sql);
        }

        $query->selectRaw(DB::getDriverName() === 'pgsql' ? 'cast(? as varchar), cast(? as date)' : '?, ?', [$name, $day->toDateString()]);
        DB::table($table)->insertUsing([...$by, ...array_keys($metrics), 'load_id', 'date'], $query);
    }

    private function forget(string $name): void
    {
        DB::table(self::VISITS)->where('load_id', $name)->delete();
        DB::table(self::INSTITUTIONS)->where('load_id', $name)->delete();
    }
}
