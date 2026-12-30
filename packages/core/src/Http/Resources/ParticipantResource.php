<?php

namespace Pkp\Core\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Pkp\Core\Enums\Role;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\UserGroupMembership;

/**
 * Somebody who works on a submission in one of their roles.
 *
 * @mixin StageAssignment
 */
final class ParticipantResource extends Resource
{
    public function toArray(Request $request): array
    {
        $role = $this->userGroup->role_id;
        $canUpdate = Gate::allows('update', $this->resource);

        return [
            'id' => $this->id,
            'userId' => $this->user_id,
            'name' => $this->user->name(),
            'username' => $this->user->username,
            'initials' => $this->user->initials(),
            'userGroup' => ['id' => $this->user_group_id, 'name' => $this->userGroup->name, 'role' => $this->enum($role)],
            'stages' => $this->userGroup->workflowStages()->map($this->enum(...)),
            // Nobody works in a role that has ended or with an account that is disabled.
            'isActive' => ! $this->user->disabled && $this->user->memberships
                ->contains(fn (UserGroupMembership $membership) => $membership->user_group_id === $this->user_group_id),
            'assignedAt' => $this->date_assigned->toIso8601String(),
            'recommendOnly' => $role->decides() ? $this->recommend_only : null,
            'canChangeMetadata' => $this->can_change_metadata,
            'can' => [
                'changeRecommendOnly' => $canUpdate && $role->decides() && Gate::allows('limitDecisions', [StageAssignment::class, $this->submission]),
                'changeMetadataAccess' => $canUpdate && $role !== Role::Manager,
                'impersonate' => Gate::allows('impersonate', $this->user),
                'delete' => Gate::allows('delete', $this->resource),
            ],
        ];
    }
}
