<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\UserGroupMembership;

/**
 * A role that somebody has, had or will have.
 *
 * @mixin UserGroupMembership
 */
final class UserRoleResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'userGroupId' => $this->user_group_id,
            'name' => $this->userGroup->name,
            'role' => $this->enum($this->userGroup->role_id),
            'startDate' => $this->date_start?->toDateString(),
            'endDate' => $this->date_end?->toDateString(),
            'isActive' => $this->resource->isActive(),
            'hasEnded' => $this->resource->hasEnded(),
            'isOnMasthead' => (bool) $this->masthead,
        ];
    }
}
