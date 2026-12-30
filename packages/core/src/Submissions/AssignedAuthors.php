<?php

namespace Pkp\Core\Submissions;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * The authors who can sign in and follow their submission, as opposed to the
 * contributors, who are named in the article. The context writes to them.
 */
final class AssignedAuthors
{
    /**
     * @param  WorkflowStage|null  $stage  only those whose role takes part in this stage
     * @return Collection<int, User> the first one is usually who has submitted it
     */
    public static function of(Submission $submission, ?WorkflowStage $stage = null): Collection
    {
        $context = $submission->loadMissing('context')->context;

        return $submission->stageAssignments()
            ->whereHas('userGroup', fn (Builder $groups) => $groups
                ->where('role_id', Role::Author)
                ->when($stage, fn (Builder $groups, WorkflowStage $stage) => $groups
                    ->whereHas('stages', fn (Builder $stages) => $stages->where('stage_id', $stage->configured()))))
            // An assignment counts only as long as the user still has the role.
            ->whereHas('user', fn (Builder $users) => $users->scopes(['inRole' => [$context, Role::Author]]))
            ->with('user')
            ->orderBy('stage_assignment_id')
            ->get()
            ->map(fn (StageAssignment $assignment) => $assignment->user)
            ->unique('user_id')
            ->values()
            ->toBase();
    }
}
