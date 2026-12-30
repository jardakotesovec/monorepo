<?php

namespace Pkp\Core\Queries;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\UserGroupMembership;

/** Who can be given every new submission of a section or category: people with an editorial role in the first stage. */
final class AssignableEditors
{
    /** @return Builder<UserGroupMembership> one for each role of a person */
    public function of(Context $context): Builder
    {
        return UserGroupMembership::query()
            ->active()
            ->whereHas('user', fn (Builder $user) => $user->where('disabled', 0))
            ->whereHas('userGroup', fn (Builder $group) => $group
                ->where('context_id', $context->id)
                ->whereIn('role_id', [Role::Manager, Role::SectionEditor, Role::Assistant])
                ->whereHas('stages', fn (Builder $stages) => $stages->where('stage_id', WorkflowStage::first())))
            ->with('user', 'userGroup');
    }
}
