<?php

namespace App\Queries;

use App\Models\UserGroup;
use Illuminate\Support\Collection;

final readonly class MastheadRole
{
    /** @param Collection<int, MastheadMember> $members by family name */
    public function __construct(public UserGroup $userGroup, public Collection $members) {}
}
