<?php

namespace App\Models;

use App\Support\ErrorSummary;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Events\CallQueuedListener;
use Illuminate\Mail\SendQueuedMailable;
use Illuminate\Support\Facades\Crypt;

/** A job that was tried in vain. The queue writes the table, see config/queue.php. */
final class FailedJob extends Model
{
    protected function casts(): array
    {
        return ['payload' => 'array', 'failed_at' => 'datetime'];
    }

    /** "SendMessage". The payload itself can hold addresses and links with a key, so do not show it. */
    public function name(): string
    {
        return class_basename($this->payload['displayName'] ?? '');
    }

    /** Why trying again makes no sense, for whoever would do it. Null if it does. */
    public function obstacle(): ?string
    {
        return match (true) {
            $this->isWithoutCode() => __('admin.jobs.failed.withoutCode'),
            $this->isUnreadable() => __('admin.jobs.failed.unreadable'),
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

    /** From an earlier version of the application, which had other jobs, or from a plugin that is not there any more. */
    private function isWithoutCode(): bool
    {
        $class = $this->payload['data']['commandName'] ?? null;
        // Laravel's own jobs for emails and listeners are named after what they carry.
        $carried = in_array($class, [SendQueuedMailable::class, CallQueuedListener::class], true) ? $this->payload['displayName'] ?? null : null;

        return array_any(array_filter([$class, $carried]), fn (string $name) => ! class_exists($name));
    }

    /** Encrypted with another key. */
    private function isUnreadable(): bool
    {
        $command = $this->payload['data']['command'] ?? 'O:';

        // An object that was written down as it is.
        if (str_starts_with($command, 'O:')) {
            return false;
        }

        try {
            Crypt::decryptString($command);
        } catch (DecryptException) {
            return true;
        }

        return false;
    }
}
