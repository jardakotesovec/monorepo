<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;

/** A participant: a user who works on a submission in one of their roles. */
final class StageAssignment extends Model
{
    use HasFactory;

    protected $primaryKey = 'stage_assignment_id';

    protected function casts(): array
    {
        return [
            'date_assigned' => 'datetime',
            'recommend_only' => 'boolean',
            'can_change_metadata' => 'boolean',
        ];
    }

    /**
     * Those of editors who work in the stage, i.e. who decide there or recommend
     * a decision. Nobody does with an account that is disabled or a role that has ended.
     */
    #[Scope]
    protected function deciders(Builder $query, WorkflowStage $stage): void
    {
        $query->whereHas('userGroup', fn (Builder $groups) => $groups
            ->whereIn('role_id', Role::deciding())
            ->whereHas('stages', fn (Builder $stages) => $stages->where('stage_id', $stage->configured())))
            ->whereHas('user', fn (Builder $users) => $users->where('disabled', 0)
                ->whereHas('memberships', fn (Builder $memberships) => $memberships->scopes('active')
                    ->whereColumn('user_user_groups.user_group_id', 'stage_assignments.user_group_id')));
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class, 'submission_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<UserGroup, $this> */
    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'user_group_id');
    }
}
