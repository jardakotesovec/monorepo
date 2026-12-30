<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/** An editor who gets every new submission of a section or category, in the given role. */
final class AutomaticAssignment extends Model
{
    use HasFactory;

    protected $table = 'subeditor_submission_group';

    protected $primaryKey = 'subeditor_submission_group_id';

    /** Those of people who still have the role. */
    #[Scope]
    protected function inForce(Builder $query): void
    {
        $query->whereHas('user', fn (Builder $user) => $user
            ->where('disabled', 0)
            ->whereHas('memberships', fn (Builder $memberships) => $memberships
                ->scopes('active')
                ->whereColumn('user_user_groups.user_group_id', 'subeditor_submission_group.user_group_id')));
    }

    /** @return BelongsTo<Context, $this> */
    public function context(): BelongsTo
    {
        return $this->belongsTo(Context::class, 'context_id');
    }

    /**
     * The section or category.
     *
     * @return MorphTo<\Illuminate\Database\Eloquent\Model, $this>
     */
    public function area(): MorphTo
    {
        return $this->morphTo('area', 'assoc_type', 'assoc_id');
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
