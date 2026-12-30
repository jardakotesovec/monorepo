<?php

namespace Pkp\Core\Support;

/** What somebody types into a search field, for conditions with LIKE. */
final class SearchPhrase
{
    /** Every word is a condition of its own, and a database can spend minutes on a query with hundreds of them. */
    private const int MOST_WORDS = 10;

    /** @return list<string> the first ones, each once */
    public static function words(?string $phrase): array
    {
        $words = preg_split('/\s+/u', trim((string) $phrase), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return array_slice(array_values(array_unique($words)), 0, self::MOST_WORDS);
    }

    /** Finds the text anywhere. */
    public static function containing(string $text): string
    {
        return '%'.self::startingWith($text);
    }

    public static function startingWith(string $text): string
    {
        return addcslashes($text, '%_\\').'%';
    }

    /** Whether it can be the number of something, and one that the database accepts. */
    public static function isNumber(string $word): bool
    {
        return ctype_digit($word) && strlen($word) < 10;
    }
}
