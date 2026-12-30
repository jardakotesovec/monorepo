<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Version 3 made its tables in MySQL and MariaDB with a character set that has no emoji and lacks rare Chinese characters.
 * Here they get the one of a new installation.
 */
final readonly class CharacterSet
{
    public const string NAME = 'utf8mb4';

    /** In MariaDB values in JSON are texts that have to stay so. */
    private const string COLLATION_OF_JSON = 'utf8mb4_bin';

    /** Some tables of version 3 can have the new set already. Then all get their order of letters, as two of them cannot be compared. */
    public function collation(): string
    {
        return DB::getConfig('charset') === self::NAME ? DB::getConfig('collation') : 'utf8mb4_unicode_ci';
    }

    /**
     * The order of letters that most tables have, if it is another one than that of the connection. A text of the one cannot
     * be compared with one of the other, unless they also have two sets, of which one holds all of the other.
     */
    public function otherCollation(): ?string
    {
        if (DB::getDriverName() === 'pgsql') {
            return null;
        }

        $ofTables = DB::table('information_schema.tables')->where('table_schema', DB::getDatabaseName())->where('table_type', 'BASE TABLE')
            ->groupBy('table_collation')->orderByRaw('count(*) desc')->value('table_collation as name');
        $ofConnection = DB::scalar('select @@collation_connection');

        return $ofTables !== null && $ofTables !== $ofConnection && Str::before($ofTables, '_') === Str::before($ofConnection, '_') ? $ofTables : null;
    }

    /** @return list<string> also those without a text, as a new column takes the set of its table. None in PostgreSQL */
    public function oldTables(): array
    {
        if (DB::getDriverName() === 'pgsql') {
            return [];
        }

        return DB::table('information_schema.tables')->where('table_schema', DB::getDatabaseName())->where('table_type', 'BASE TABLE')
            ->where(fn (Builder $query) => $query->where('table_collation', '!=', $this->collation())->orWhereIn('table_name', $this->oldColumns()->select('table_name')))
            ->orderBy('name')->pluck('table_name as name')->all();
    }

    /**
     * Not "convert to character set", which makes every column of type TEXT a size larger than in a new installation.
     *
     * The row format is that of new tables, too. In older ones an index holds only 191 characters of the new set.
     */
    public function convert(string $table): void
    {
        $columns = $this->oldColumns()->where('table_name', $table)->pluck('column_name as name')
            ->map(fn (string $name) => ', modify '.$this->definition($table, $name));

        DB::statement("alter table `$table` default character set ".self::NAME." collate {$this->collation()}, row_format=dynamic".$columns->implode(''));
    }

    private function oldColumns(): Builder
    {
        return DB::table('information_schema.columns')->where('table_schema', DB::getDatabaseName())
            ->whereNotIn('collation_name', [$this->collation(), self::COLLATION_OF_JSON]);
    }

    /** How the table was made says all of it, in the way in which MySQL and MariaDB each want to read it again. */
    private function definition(string $table, string $column): string
    {
        $lines = new Collection(explode("\n", ((array) DB::selectOne("show create table `$table`"))['Create Table']));
        $line = $lines->firstOrFail(fn (string $line) => str_starts_with($line, "  `$column` "));

        return preg_replace('/^  (`[^`]+` \w+(?:\([^)]*\))?)(?: CHARACTER SET \w+)?(?: COLLATE \w+)?(.*?),?$/',
            '$1 character set '.self::NAME." collate {$this->collation()}$2", $line);
    }
}
