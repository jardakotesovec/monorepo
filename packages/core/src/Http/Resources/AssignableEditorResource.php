<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Pkp\Core\Models\AutomaticAssignment;
use Pkp\Core\Models\UserGroupMembership;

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
