<?php

namespace Pkp\Core\Upgrade;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Gives a table of an old database the keys and indexes that it has in a new one. They are found by their columns, since
 * their names depend on the version that made them. What is right already stays as it is, so this can run again.
 */
final readonly class TableRepair
{
    public function __construct(private string $table) {}

    /** @param 'cascade'|'no action'|'set null' $onDelete */
    public function foreignKey(string $column, string $references, string $key, string $onDelete): self
    {
        $existing = $this->foreignKeysOf($column);

        if (count($existing) === 1 && $existing[0]['foreign_table'] === $references && $existing[0]['on_delete'] === $onDelete) {
            return $this;
        }

        $this->dropForeignKeys($column);

        if (collect(Schema::getColumns($this->table))->firstWhere('name', $column)['nullable']) {
            DB::table($this->table)->whereNotNull($column)
                ->whereNotExists(fn ($query) => $query->selectRaw('1')->from("$references as parent")->whereColumn("parent.$key", "$this->table.$column"))
                ->update([$column => null]);
        }

        Schema::table($this->table, fn (Blueprint $table) => $table->foreign($column)->references($key)->on($references)->onDelete($onDelete));

        return $this;
    }

    /** @param list<string> $columns */
    public function index(array $columns, ?string $name = null): self
    {
        if (! Schema::hasIndex($this->table, $columns)) {
            Schema::table($this->table, fn (Blueprint $table) => $table->index($columns, $name));
        }

        return $this;
    }

    /**
     * In this order, which decides what it is good for besides being unique.
     *
     * @param  list<string>  $columns
     */
    public function unique(array $columns): self
    {
        if (! Schema::hasIndex($this->table, $columns, 'unique')) {
            foreach (Schema::getIndexes($this->table) as $index) {
                if ($index['unique'] && array_diff($columns, $index['columns']) === [] && count($columns) === count($index['columns'])) {
                    Schema::table($this->table, fn (Blueprint $table) => $table->dropUnique($index['name']));
                }
            }

            Schema::table($this->table, fn (Blueprint $table) => $table->unique($columns));
        }

        return $this;
    }

    /**
     * For finding rows of settings by what is in them. MySQL takes the beginning of a long text.
     *
     * @param  list<string>  $names  the only settings that PostgreSQL has in it, all if there are none
     */
    public function indexOfValues(array $names = []): self
    {
        if (! Schema::hasIndex($this->table, "{$this->table}_name_value")) {
            $only = $names === [] ? '' : " where setting_name in ('".implode("', '", $names)."')";

            DB::unprepared("create index {$this->table}_name_value on $this->table ".(DB::getDriverName() === 'pgsql'
                ? "(setting_name, setting_value)$only"
                : '(setting_name(50), setting_value(150))'));
        }

        return $this;
    }

    /** @param list<string> $columns */
    public function dropIndex(array $columns): self
    {
        foreach (Schema::getIndexes($this->table) as $index) {
            if ($index['columns'] === $columns) {
                Schema::table($this->table, fn (Blueprint $table) => $table->dropIndex($index['name']));
            }
        }

        return $this;
    }

    /** @param list<string> $columns */
    public function dropUnique(array $columns): self
    {
        foreach (Schema::getIndexes($this->table) as $index) {
            if ($index['unique'] && ! $index['primary'] && $index['columns'] === $columns) {
                Schema::table($this->table, fn (Blueprint $table) => $table->dropUnique($index['name']));
            }
        }

        return $this;
    }

    /** With its key and index. */
    public function dropColumn(string $column): self
    {
        if (Schema::hasColumn($this->table, $column)) {
            $this->dropForeignKeys($column);
            $this->dropIndex([$column]);
            Schema::dropColumns($this->table, $column);
        }

        return $this;
    }

    private function dropForeignKeys(string $column): void
    {
        foreach ($this->foreignKeysOf($column) as $key) {
            Schema::table($this->table, fn (Blueprint $table) => $table->dropForeign($key['name']));
        }
    }

    /** @return list<array{name: string, columns: list<string>, foreign_table: string, on_delete: string}> */
    private function foreignKeysOf(string $column): array
    {
        return array_values(array_filter(Schema::getForeignKeys($this->table), fn (array $key) => $key['columns'] === [$column]));
    }
}
