<?php

namespace Pkp\Core\Testing;

use Illuminate\Database\Connection;

/**
 * What is different between the tables of two databases. The order of columns does not count, nor do the names of keys and
 * indexes: they tell which version made them, and migrations find them by their columns. An index that is there twice, as
 * some are after an upgrade, counts once.
 */
final class CompareSchema
{
    /**
     * Tables of version 3 that nobody reads any more. An upgrade leaves them. The custom pages have been copied from
     * static_pages. In metrics_old is usage that 3.4 could not take over, for example of works that were deleted. The last
     * line is of plugins and of versions before 3.3.
     */
    public const array LEFT_BEHIND = [
        'auth_sources', 'metadata_description_settings', 'metadata_descriptions', 'metrics_old', 'notification_mail_list', 'static_page_settings', 'static_pages',
        'external_feed_settings', 'external_feeds', 'markup_jobinfos', 'rt_contexts', 'rt_searches', 'rt_versions', 'series_editors', 'submission_artwork_files', 'submission_supplementary_files',
    ];

    /**
     * @param  array<string, string>  $is  from describe()
     * @param  array<string, string>  $shouldBe
     * @return list<string> one line for each difference
     */
    public static function differences(array $is, array $shouldBe): array
    {
        $lines = [];

        foreach (array_keys($shouldBe + $is) as $what) {
            if (($is[$what] ?? null) !== ($shouldBe[$what] ?? null)) {
                $lines[] = "$what: is ".($is[$what] ?? 'missing').', should be '.($shouldBe[$what] ?? 'missing');
            }
        }

        sort($lines);

        return $lines;
    }

    /** @return array<string, string> what there is and what it is like */
    public static function describe(Connection $connection): array
    {
        $schema = $connection->getSchemaBuilder();
        $all = [];

        foreach ($schema->getTables($schema->getCurrentSchemaName()) as ['name' => $table, 'collation' => $collation]) {
            if (in_array($table, self::LEFT_BEHIND, true)) {
                continue;
            }

            // What a new column gets. PostgreSQL has none.
            $all[$table] = $collation ?? 'there';

            foreach ($schema->getColumns($table) as $column) {
                $all["$table.{$column['name']}"] = trim("{$column['type']} {$column['collation']}").($column['nullable'] ? ' null' : ' not null')
                    // The sequence behind a default can have the name of an earlier version.
                    .match (true) {
                        $column['auto_increment'] => ' counted',
                        $column['default'] === null => '',
                        // PostgreSQL writes a number as '0'::smallint, or as 0 if version 3.1 made the table.
                        default => ' default '.preg_replace("/^'(-?[\d.]+)'::.*$/", '$1', $column['default']),
                    };
            }

            foreach ($schema->getForeignKeys($table) as $key) {
                $name = "$table foreign key (".implode(', ', $key['columns']).')';
                // Two on the same columns are a difference: the stricter one decides.
                $all[$name] = (isset($all[$name]) ? "$all[$name] and " : '')."{$key['foreign_table']} (".implode(', ', $key['foreign_columns'])."), on delete {$key['on_delete']}, on update {$key['on_update']}";
            }

            foreach ($schema->getIndexes($table) as $index) {
                $all["$table index (".implode(', ', $index['columns']).')'.($index['unique'] ? ' unique' : '').($index['primary'] ? ' primary' : '')] = 'there';
            }
        }

        return $all;
    }
}
