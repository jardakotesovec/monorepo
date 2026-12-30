<?php

namespace Pkp\Core\Queries;

use Illuminate\Support\Str;
use Pkp\Core\Models\User;
use Pkp\Core\Rules\Username;

/** A username for a new account that nobody has yet: "jdoe" for Jane Doe, then "jdoe1". */
final class UsernameSuggestion
{
    /** Leaves room for a number. */
    private const int LENGTH = 28;

    public static function for(string $givenName, ?string $familyName): string
    {
        $given = self::letters($givenName);
        $family = self::letters((string) $familyName);
        $base = substr($family === '' ? $given : substr($given, 0, 1).$family, 0, self::LENGTH) ?: 'user';

        for ($name = $base, $number = 1; ! self::isFree($name); $number++) {
            $name = $base.$number;
        }

        return $name;
    }

    private static function letters(string $name): string
    {
        return preg_replace('/[^a-z0-9]/', '', Str::lower(Str::ascii($name)));
    }

    /** @see Username */
    private static function isFree(string $name): bool
    {
        return ! User::query()->whereLogin('username', $name)->exists();
    }
}
