<?php

namespace App\Submissions;

use App\Enums\Role;
use App\Enums\WorkflowStage;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * The authors who can sign in and follow their submission, as opposed to the
 * contributors, who are named in the article. The journal writes to them.
 */
final class AssignedAuthors
{
    /**
     * @param  WorkflowStage|null  $stage  only those whose role takes part in this stage
     * @return Collection<int, User> the first one is usually who has submitted it
     */
    public static function of(Submission $submission, ?WorkflowStage $stage = null): Collection
    {
        $journal = $submission->loadMissing('journal')->journal;

        return $submission->stageAssignments()
            ->whereHas('userGroup', fn (Builder $groups) => $groups
                ->where('role_id', Role::Author)
                ->when($stage, fn (Builder $groups, WorkflowStage $stage) => $groups
                    ->whereHas('stages', fn (Builder $stages) => $stages->where('stage_id', $stage->configured()))))
            // An assignment counts only as long as the user still has the role.
            ->whereHas('user', fn (Builder $users) => $users->scopes(['inRole' => [$journal, Role::Author]]))
            ->with('user')
            ->orderBy('stage_assignment_id')
            ->get()
            ->map(fn (StageAssignment $assignment) => $assignment->user)
            ->unique('user_id')
            ->values()
            ->toBase();
    }
}
