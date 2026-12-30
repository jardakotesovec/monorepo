<?php

namespace Pkp\Core\Counter;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Something that COUNTER has a number for. Fatal ones are thrown, warnings are part of the report. */
final class CounterException extends RuntimeException
{
    public function __construct(
        private readonly int $number,
        private readonly string $severity,
        private readonly string $title,
        private readonly string $details,
    ) {
        parent::__construct($title);
    }

    public static function warning(int $number, string $title, string $details): self
    {
        return new self($number, 'Warning', $title, $details);
    }

    public function render(): JsonResponse
    {
        return new JsonResponse($this->toArray(), 400);
    }

    /** What the client has asked wrongly is nothing for the log. */
    public function report(): bool
    {
        return true;
    }

    /** @return array{Code: int, Severity: string, Message: string, Data: string} */
    public function toArray(): array
    {
        return ['Code' => $this->number, 'Severity' => $this->severity, 'Message' => $this->title, 'Data' => $this->details];
    }

    public function __toString(): string
    {
        return "$this->number:$this->title($this->details)";
    }
}
