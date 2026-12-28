<?php

namespace App\Models;

/** A job that waits, or runs just now. The queue writes the table if it is kept in the database. */
final class QueuedJob extends Model
{
    protected $table = 'jobs';

    protected function casts(): array
    {
        return ['payload' => 'array', 'attempts' => 'integer', 'reserved_at' => 'datetime', 'available_at' => 'datetime', 'created_at' => 'datetime'];
    }

    /** "SendMessage", see FailedJob::name(). */
    public function name(): string
    {
        return class_basename($this->payload['displayName'] ?? '');
    }
}
