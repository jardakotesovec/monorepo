<?php

namespace Pkp\Core\Events;

use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Events\Dispatchable;

/**
 * Many submissions are about to be deleted at once, without their models. For listeners without a queue, which delete
 * what no foreign key deletes, see EraseSubmissions::deleteOwned().
 */
final readonly class ErasingSubmissions
{
    use Dispatchable;

    /** @param Builder $submissions selects their ids */
    public function __construct(public Builder $submissions) {}
}
