<?php

namespace App\Queries;

use App\Models\User;
use App\Models\UserGroupMembership;
use Illuminate\Support\Collection;

final readonly class MastheadMember
{
    /** @param Collection<int, UserGroupMembership> $periods the last one first */
    public function __construct(public User $user, public Collection $periods) {}
}
