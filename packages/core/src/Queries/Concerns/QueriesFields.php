<?php

namespace Pkp\Core\Queries\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\Publication;
use Pkp\Core\Support\SearchPhrase;

/** Searching and ordering by fields that are kept in the settings table of a model. */
trait QueriesFields
{
    /**
     * Every word has to be in one of the fields.
     *
     * @template TModel of \Illuminate\Database\Eloquent\Model
     *
     * @param  Builder<TModel>  $query
     * @param  list<string>  $settings  names in the settings table
     * @param  (\Closure(Builder<TModel>, string): mixed)|null  $orElse  where else a word may be, given as a pattern for LIKE
     */
    protected function searchFields(Builder $query, array $settings, ?string $search, ?\Closure $orElse = null): void
    {
        foreach (SearchPhrase::words($search) as $word) {
            $pattern = SearchPhrase::containing($word);

            $query->where(fn (Builder $query) => $query
                ->whereHas('settingRows', fn (Builder $rows) => $rows->whereIn('setting_name', $settings)->whereLike('setting_value', $pattern))
                ->when($orElse !== null, fn (Builder $query) => $orElse($query, $pattern)));
        }
    }

    /**
     * By a localized field in the language of the reader, or in another if there is no such value.
     *
     * @param  Builder<Institution>|Builder<Publication>  $query
     */
    protected function orderByField(Builder $query, string $setting, string $direction = 'asc'): void
    {
        $rows = $query->getModel()->settingRows();

        $query->orderBy($rows->getQuery()->toBase()
            ->cloneWithout(['wheres'])->cloneWithoutBindings(['where'])
            ->whereColumn($rows->getQualifiedForeignKeyName(), $rows->getQualifiedParentKeyName())
            ->where('setting_name', $setting)
            ->where('setting_value', '!=', '')
            ->orderByRaw('case locale when ? then 0 else 1 end', [app()->getLocale()])
            ->orderBy('locale')
            ->limit(1)
            ->selectRaw('lower(setting_value)'), $direction);
    }
}
