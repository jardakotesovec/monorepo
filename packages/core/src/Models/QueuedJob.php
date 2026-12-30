<?php

namespace Pkp\Core\Models;

use Pkp\Core\Background\JobPayload;

/** A job that waits, or runs just now. The queue writes the table if it is kept in the database. */
final class QueuedJob extends Model
{
    protected $table = 'jobs';

    protected function casts(): array
    {
        return ['payload' => 'array', 'attempts' => 'integer', 'reserved_at' => 'datetime', 'available_at' => 'datetime', 'created_at' => 'datetime'];
    }

    public function name(): string
    {
        return new JobPayload($this->payload)->name();
    }
}
