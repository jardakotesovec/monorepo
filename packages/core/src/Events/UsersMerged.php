<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\User;

/**
 * One account takes the place of another, which is about to be deleted. Listen
 * to it, without a queue, to move what a plugin keeps about users.
 */
final readonly class UsersMerged
{
    use Dispatchable;

    public function __construct(public User $merged, public User $into) {}
}
