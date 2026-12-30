<?php

namespace Pkp\Core\Actions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Model;

/** Puts a list in another order. What is not named comes after the others, in the order it had. */
final readonly class SaveOrder
{
    /**
     * @param  Builder<covariant Model>|Relation<covariant Model, covariant Model, mixed>  $list  all of it, as it is now
     * @param  list<int>  $ids
     */
    public function handle(Builder|Relation $list, array $ids, string $column = 'seq'): void
    {
        DB::transaction(function () use ($list, $ids, $column) {
            $key = $list->getModel()->getKeyName();
            $present = $list->clone()->toBase()->lockForUpdate()->pluck($key)->all();

            if (array_diff($ids, $present) !== []) {
                throw StateConflict::listChanged();
            }

            $ordered = [...$ids, ...array_diff($present, $ids)];
            $places = implode(' ', array_map(fn (int $place, int|string $id) => sprintf('when %d then %d', $id, $place + 1), array_keys($ordered), $ordered));

            $rows = $list->clone()->reorder()->toBase()->whereIn($key, $ordered);

            // Two references cannot have the same place, not even for a moment.
            $rows->clone()->update([$column => DB::raw("-$column - 1")]);
            $rows->clone()->update([$column => DB::raw("case $key $places end")]);
        });
    }
}
