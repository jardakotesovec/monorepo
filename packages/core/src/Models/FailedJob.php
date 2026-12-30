<?php

namespace Pkp\Core\Models;

use Pkp\Core\Background\JobPayload;
use Pkp\Core\Support\ErrorSummary;

/** A job that was tried in vain. The queue writes the table, see config/queue.php. */
final class FailedJob extends Model
{
    protected function casts(): array
    {
        return ['payload' => 'array', 'failed_at' => 'datetime'];
    }

    public function name(): string
    {
        return new JobPayload($this->payload)->name();
    }

    /** Why trying again makes no sense, for whoever would do it. Null if it does. */
    public function obstacle(): ?string
    {
        $payload = new JobPayload($this->payload);

        return match (true) {
            $payload->isWithoutCode() => __('admin.jobs.failed.withoutCode'),
            $payload->isUnreadable() => __('admin.jobs.failed.unreadable'),
            default => null,
        };
    }

    public function error(): string
    {
        return ErrorSummary::fromText($this->exception);
    }

    /** @return list<string> where it happened */
    public function trace(): array
    {
        return ErrorSummary::trace($this->exception);
    }
}
