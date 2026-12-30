<?php

namespace Pkp\Core\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone who takes part in a task or discussion. A task has one participant who is responsible. */
final class EditorialTaskParticipant extends Model
{
    protected $table = 'edit_task_participants';

    protected $primaryKey = 'edit_task_participant_id';

    protected function casts(): array
    {
        return ['is_responsible' => 'boolean'];
    }

    /** @return BelongsTo<EditorialTask, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(EditorialTask::class, 'edit_task_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
