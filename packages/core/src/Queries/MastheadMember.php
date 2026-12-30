<?php

namespace Pkp\Core\Queries;

use Illuminate\Support\Collection;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupMembership;

final readonly class MastheadMember
{
    /** @param Collection<int, UserGroupMembership> $periods the last one first */
    public function __construct(public User $user, public Collection $periods) {}
}
