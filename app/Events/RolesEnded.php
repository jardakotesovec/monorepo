<?php

namespace App\Events;

use App\Models\User;
use App\Models\UserGroup;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Somebody does not have one or more roles of a journal any more. */
final readonly class RolesEnded
{
    use Dispatchable, SerializesModels;

    public function __construct(
        public User $user,
        /** @var Collection<int, UserGroup> all of the same journal */
        public Collection $userGroups,
        /** Tell the user by email. */
        public bool $notify,
    ) {}
}
