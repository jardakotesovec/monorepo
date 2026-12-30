<?php

namespace Pkp\Core\Models;

/** The last run of a recurring task. Written by Pkp\Core\Background\TaskHistory. */
final class ScheduledTask extends Model
{
    protected $primaryKey = 'name';

    protected $keyType = 'string';

    public $incrementing = false;

    protected function casts(): array
    {
        return ['last_started_at' => 'datetime', 'last_finished_at' => 'datetime'];
    }
}
