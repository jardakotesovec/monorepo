<?php

namespace Pkp\Core\Oai;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/**
 * What an application lets others harvest: its works, or the forms in which readers get them.
 *
 * When something is not online any more, the application tells Tombstones. That a whole context is not, the core knows.
 */
interface OaiSource
{
    public function names(): OaiNames;

    /**
     * What is online, joined with `publications` and `submissions`, with the column `changed`. Of the filter it only heeds the
     * identifier and the sets of names(); OaiRecords does the rest.
     *
     * @param  Collection<int, Context>  $contexts  in which it is
     * @return Builder<covariant Model>
     */
    public function live(Collection $contexts, OaiFilter $filter): Builder;

    /** @param Model $item one of live() */
    public function record(Model $item): OaiRecord;
}
