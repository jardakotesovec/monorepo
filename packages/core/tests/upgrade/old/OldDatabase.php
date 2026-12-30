<?php

namespace Pkp\Core\Tests\Upgrade\Old;

use Illuminate\Database\Connection;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;

/** Writes into the tables of 3.3, 3.4 or 3.5, whose columns differ a little. */
final class OldDatabase
{
    /** The number of a parent that is not there. */
    public const int GONE = 990000;

    /** What lies between a row and its next copy, more than the datasets have of anything. */
    public const int STEP = 2000;

    /** @var array<string, array<string, array{name: string, type_name: string, nullable: bool, default: mixed, auto_increment: bool}>> */
    private array $columns = [];

    public function __construct(public readonly Connection $connection, public readonly string $application) {}

    public function isMySql(): bool
    {
        return $this->connection->getDriverName() !== 'pgsql';
    }

    /** "journal", "press" or "server", as the tables are called. OPS called its servers journals until 3.3. */
    public function context(): string
    {
        return match (true) {
            $this->application === 'omp' => 'press',
            $this->application === 'ops' && $this->has('servers') => 'server',
            default => 'journal',
        };
    }

    public function has(string $table): bool
    {
        return $this->columnsOf($table) !== [];
    }

    public function table(string $table): Builder
    {
        return $this->connection->table($table);
    }

    /**
     * A row with the values that are given. Columns that this version does not have are left out, and those that need a
     * value get one that says nothing.
     *
     * @param  array<string, mixed>  $values
     */
    public function put(string $table, array $values): void
    {
        $columns = $this->columnsOf($table);

        if ($columns === []) {
            return;
        }

        foreach ($columns as $name => $column) {
            if (! array_key_exists($name, $values) && ! $column['nullable'] && $column['default'] === null && ! $column['auto_increment']) {
                $values[$name] = match (true) {
                    str_contains($column['type_name'], 'time') => '2015-01-05 10:00:00',
                    $column['type_name'] === 'date' => '2015-01-05',
                    str_contains($column['type_name'], 'char'), str_contains($column['type_name'], 'text') => '',
                    default => 0,
                };
            }
        }

        $this->attempt("$table ".json_encode($values), fn () => $this->table($table)->insert(array_intersect_key($values, $columns)));
    }

    /** @param array<string, mixed> $where */
    public function change(string $table, array $where, array $values): void
    {
        $columns = $this->columnsOf($table);

        if (array_diff_key($where + $values, $columns) === []) {
            $this->attempt("$table ".json_encode($values), fn () => $this->table($table)->where($where)->update($values));
        }
    }

    /** A row of settings over the one that is there. @param  array<string, mixed>  $owner */
    public function setting(string $table, array $owner, string $name, ?string $value, string $locale = ''): void
    {
        if (! $this->has($table)) {
            return;
        }

        $this->table($table)->where([...$owner, 'setting_name' => $name, 'locale' => $locale])->delete();
        $this->put($table, [...$owner, 'setting_name' => $name, 'locale' => $locale, 'setting_value' => $value, 'setting_type' => 'string']);
    }

    /** A table for the statements of multiply(), with the numbers from 1 on. */
    public function countTo(int $last): void
    {
        $this->connection->statement('create temporary table numbers (n integer not null primary key)');

        foreach (array_chunk(range(1, $last), 5000) as $numbers) {
            $this->table('numbers')->insert(array_map(fn (int $number) => ['n' => $number], $numbers));
        }
    }

    /**
     * Copies the rows that are there now.
     *
     * @param  list<string>  $ids  columns that count on by STEP in every copy, those that this version does not have are left out
     * @param  array<string, string>  $others  SQL for columns with another value
     * @param  string  $which  SQL for the rows to copy
     */
    public function multiply(string $table, int $copies, array $ids, array $others = [], string $which = '1 = 1'): void
    {
        $columns = $this->columnsOf($table);

        if ($columns === []) {
            return;
        }

        $grammar = $this->connection->getQueryGrammar();
        $values = array_map(fn (string $name) => match (true) {
            isset($others[$name]) => $others[$name],
            // 0 stands for none.
            in_array($name, $ids, true) => "case when {$grammar->wrap("old.$name")} > 0 then {$grammar->wrap("old.$name")} + n * ".self::STEP." else {$grammar->wrap("old.$name")} end",
            default => $grammar->wrap("old.$name"),
        }, array_keys($columns));

        $this->connection->statement("insert into $table ({$grammar->columnize(array_keys($columns))}) select ".implode(', ', $values)." from $table old cross join numbers where n <= $copies and $which");
    }

    /** PostgreSQL does not notice that numbers have been given out. */
    public function resetCounters(): void
    {
        if ($this->isMySql()) {
            return;
        }

        foreach ($this->connection->select("select s.relname as sequence, t.relname as table_name, a.attname as column_name from pg_class s
            join pg_depend d on d.objid = s.oid and d.deptype = 'a' join pg_class t on t.oid = d.refobjid
            join pg_attribute a on a.attrelid = t.oid and a.attnum = d.refobjsubid where s.relkind = 'S'") as $counter) {
            $this->connection->statement("select setval('$counter->sequence', coalesce((select max($counter->column_name) from $counter->table_name), 0) + 1, false)");
        }
    }

    private function attempt(string $what, callable $write): void
    {
        try {
            $write();
        } catch (QueryException $exception) {
            echo 'Refused: ', mb_substr($what, 0, 100), ' (', strtok($exception->getPrevious()->getMessage(), "\n"), ")\n";
        }
    }

    /** @return array<string, array{name: string, type_name: string, nullable: bool, default: mixed, auto_increment: bool}> */
    private function columnsOf(string $table): array
    {
        return $this->columns[$table] ??= array_column($this->connection->getSchemaBuilder()->getColumns($table), null, 'name');
    }
}
