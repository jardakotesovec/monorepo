<?php

namespace Pkp\Core\Reports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Pkp\Core\Fields\Field;

/** Two options that most reports need: the first and the last day. Both can be left open. */
final class DateRange
{
    /** @return list<Field> */
    public static function options(): array
    {
        return [
            Field::date('start_date')->label('manager.statistics.reports.from'),
            Field::date('end_date')->label('manager.statistics.reports.until'),
        ];
    }

    /**
     * @template T of Model
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    public static function limit(Builder $query, string $column, ReportRequest $request): Builder
    {
        return $query
            ->when($request->option('start_date'), fn (Builder $query, mixed $day) => $query->where($column, '>=', $day->startOfDay()))
            // Until the end of the day.
            ->when($request->option('end_date'), fn (Builder $query, mixed $day) => $query->where($column, '<', $day->startOfDay()->addDay()));
    }
}
