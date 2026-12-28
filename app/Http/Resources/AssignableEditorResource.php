<?php

namespace App\Http\Resources;

use App\Models\AutomaticAssignment;
use App\Models\UserGroupMembership;
use Illuminate\Http\Request;

/**
 * Somebody who gets, or can get, the submissions of a section or category.
 *
 * @mixin UserGroupMembership|AutomaticAssignment
 */
final class AssignableEditorResource extends Resource
{
    public function toArray(Request $request): array
    {
        return [
            /** @var int */
            'userId' => $this->user_id,
            'name' => $this->user->name(),
            /** @var int */
            'userGroupId' => $this->user_group_id,
            'userGroupName' => $this->userGroup->name,
        ];
    }
}
