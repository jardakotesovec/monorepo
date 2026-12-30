<?php

namespace Pkp\Core\Access;

use Closure;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/**
 * Undoes a change by which managers would lose their own access to the users
 * and settings of the context. As this holds for everybody who could make such
 * a change, a context always keeps somebody who can manage it.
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
    public function prevent(User $actor, Context $context, Closure $change): mixed
    {
        return DB::transaction(function () use ($actor, $context, $change) {
            $result = $change();
            $this->access->forget();

            if (! $actor->accessIn($context)->has(ContextPermission::ManageUsers)) {
                $this->access->forget();

                throw new StateConflict('own_access', __('account.ownAccess'));
            }

            return $result;
        });
    }
}
