<?php

namespace Pkp\Core\Background;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Crypt;

/** What the queue has written down about a job, and whether it can still be run here. */
final readonly class JobPayload
{
    /** @var array<string, mixed> */
    private array $payload;

    /** @param array<string, mixed>|null $payload null if it is no JSON, for example because a table was cut off when it was copied */
    public function __construct(?array $payload)
    {
        $this->payload = $payload ?? [];
    }

    /** "SendMessage". The payload itself can hold addresses and links with a key, so do not show it. */
    public function name(): string
    {
        return class_basename($this->payload['displayName'] ?? '');
    }

    public function canRun(): bool
    {
        return ! $this->isWithoutCode() && ! $this->isUnreadable();
    }

    /** From an earlier version of the application, which had other classes, or from a plugin that is not there any more. */
    public function isWithoutCode(): bool
    {
        return array_any($this->classes(), fn (string $name) => ! class_exists($name));
    }

    /** Encrypted with another key. */
    public function isUnreadable(): bool
    {
        return $this->command() === null;
    }

    /** @return list<string> its own, and those of what it carries: a mail, a listener, a model, a case of an enum */
    private function classes(): array
    {
        preg_match_all('/(?:^|[;{])[OE]:\d+:"([^":]+)|s:5:"class";s:\d+:"([^"]+)"/', (string) $this->command(), $carried);

        return array_values(array_unique([$this->payload['data']['commandName'] ?? '', ...array_filter([...$carried[1], ...$carried[2]])]));
    }

    /** The object as text, null if nobody can read it. */
    private function command(): ?string
    {
        $command = (string) ($this->payload['data']['command'] ?? '');

        // Written down as it is.
        if ($command === '' || str_starts_with($command, 'O:')) {
            return $command;
        }

        try {
            return (string) Crypt::decrypt($command);
        } catch (DecryptException) {
            return null;
        }
    }
}
