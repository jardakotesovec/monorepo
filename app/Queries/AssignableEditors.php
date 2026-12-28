<?php

namespace App\Queries;

use App\Enums\Role;
use App\Enums\WorkflowStage;
use App\Models\Journal;
use App\Models\UserGroupMembership;
use Illuminate\Database\Eloquent\Builder;

/** Who can be given every new submission of a section or category: people with an editorial role in the first stage. */
final class AssignableEditors
{
    /** @return Builder<UserGroupMembership> one for each role of a person */
    public function of(Journal $journal): Builder
    {
        return UserGroupMembership::query()
            ->active()
            ->whereHas('user', fn (Builder $user) => $user->where('disabled', 0))
            ->whereHas('userGroup', fn (Builder $group) => $group
                ->where('context_id', $journal->id)
                ->whereIn('role_id', [Role::Manager, Role::SectionEditor, Role::Assistant])
                ->whereHas('stages', fn (Builder $stages) => $stages->where('stage_id', WorkflowStage::Submission)))
            ->with('user', 'userGroup');
    }
}
