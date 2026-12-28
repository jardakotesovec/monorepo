<?php

namespace App\Access;

use App\Exceptions\StateConflict;
use App\Models\Journal;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Undoes a change by which managers would lose their own access to the users
 * and settings of the journal. As this holds for everybody who could make such
 * a change, a journal always keeps somebody who can manage it.
 */
final readonly class SelfLockout
{
    public function __construct(private AccessResolver $access) {}

    /**
     * @template T
     *
     * @param  Closure(): T  $change
     * @return T
     */
    public function prevent(User $actor, Journal $journal, Closure $change): mixed
    {
        return DB::transaction(function () use ($actor, $journal, $change) {
            $result = $change();
            $this->access->forget();

            if (! $actor->accessIn($journal)->has(JournalPermission::ManageUsers)) {
                $this->access->forget();

                throw new StateConflict('own_access', __('account.ownAccess'));
            }

            return $result;
        });
    }
}
