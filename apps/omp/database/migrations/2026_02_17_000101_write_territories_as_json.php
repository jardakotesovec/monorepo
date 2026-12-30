<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Version 3 wrote the countries and regions of sales rights and markets with serialize(). 0 meant that a market has no agent. */
return new class extends Migration
{
    private const array TERRITORY = ['countries_included', 'countries_excluded', 'regions_included', 'regions_excluded'];

    public function up(): void
    {
        foreach (['markets' => 'market_id', 'sales_rights' => 'sales_rights_id'] as $table => $key) {
            foreach (DB::table($table)->select($key, ...self::TERRITORY)->lazyById(column: $key) as $row) {
                DB::table($table)->where($key, $row->$key)->update(array_map($this->toJson(...), array_diff_key((array) $row, [$key => 0])));
            }
        }

        foreach (['agent_id', 'supplier_id'] as $column) {
            DB::table('markets')->whereNotIn($column, DB::table('representatives')->select('representative_id'))->update([$column => null]);
        }
    }

    /** What is JSON already stays: the migration can be run again after it was interrupted. */
    private function toJson(?string $text): string
    {
        if (json_validate((string) $text)) {
            return $text;
        }

        $codes = $text === null || $text === '' ? [] : @unserialize($text, ['allowed_classes' => false]);

        // The empty line of the old lists could be chosen as well.
        return json_encode(array_values(array_filter(is_array($codes) ? $codes : [], filled(...))), JSON_THROW_ON_ERROR);
    }
};
