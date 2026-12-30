<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A role that a user has, had or will have. Ended ones feed the editorial history. */
final class UserGroupMembership extends Model
{
    protected $table = 'user_user_groups';

    protected $primaryKey = 'user_user_group_id';

    protected function casts(): array
    {
        return [
            'date_start' => 'datetime',
            'date_end' => 'datetime',
            'masthead' => 'boolean',
        ];
    }

    /** The only definition of an active role. Use it everywhere. */
    #[Scope]
    protected function active(Builder $query): void
    {
        $query
            ->where(fn (Builder $query) => $query->whereNull('date_start')->orWhere('date_start', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('date_end')->orWhere('date_end', '>', now()));
    }

    /** Active now or later. Only an ended one is history. */
    #[Scope]
    protected function notEnded(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->whereNull('date_end')->orWhere('date_end', '>', now()));
    }

    /** The scope notEnded for a loaded model. */
    public function hasEnded(): bool
    {
        return $this->date_end?->isFuture() === false;
    }

    /** The scope active for a loaded model. */
    public function isActive(): bool
    {
        return ! $this->hasEnded() && $this->date_start?->isFuture() !== true;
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
