<?php

namespace Pkp\Core\Events;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;

/** Somebody does not have one or more roles of a context any more. */
final readonly class RolesEnded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        /** @var Collection<int, UserGroup> all of the same context */
        public Collection $userGroups,
        /** Tell the user by email. */
        public bool $notify,
    ) {}
}
