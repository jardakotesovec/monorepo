<?php

namespace Pkp\Core\Queries;

use Illuminate\Support\Collection;
use Pkp\Core\Models\UserGroup;

final readonly class MastheadRole
{
    /** @param Collection<int, MastheadMember> $members by family name */
    public function __construct(public UserGroup $userGroup, public Collection $members) {}
}
