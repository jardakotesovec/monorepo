<?php

namespace Pkp\Core\Support;

use Illuminate\Support\Str;
use Throwable;

/**
 * What went wrong, for administrators to read in the interface. Without the
 * values of an SQL statement, which can be personal data, keys or passwords.
 */
final class ErrorSummary
{
    public static function of(Throwable $exception): string
    {
        return self::fromText($exception::class.': '.$exception->getMessage());
    }

    /** From an exception that was stored as text: its first line. */
    public static function fromText(string $exception): string
    {
        return Str::limit(Str::before(Str::before(trim($exception), "\n"), ' (Connection:'), 500);
    }

    /**
     * The calls that led to an exception that was stored as text, without their arguments.
     *
     * @return list<string> "#0 /app/Jobs/SendMessage.php(12): App\Jobs\SendMessage->handle()"
     */
    public static function trace(string $exception): array
    {
        preg_match_all('/^(#\d+ (?:\[internal function\]|\S.*?\(\d+\)): [^(\n]+)\(/m', $exception, $matches);

        return array_map(fn (string $call) => "$call()", $matches[1]);
    }
}
