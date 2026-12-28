<?php

namespace App\Models;

use App\Enums\WorkflowStage;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A stage that members of a user group can be assigned to. */
final class UserGroupStage extends Model
{
    protected $table = 'user_group_stage';

    protected $primaryKey = 'user_group_stage_id';

    protected function casts(): array
    {
        return ['stage_id' => WorkflowStage::class];
    }

    /** @return BelongsTo<UserGroup, $this> */
    public function userGroup(): BelongsTo
    {
        return $this->belongsTo(UserGroup::class, 'user_group_id');
    }
}
