<?php

namespace Pkp\Core\Search;

/**
 * Writes a search for MySQL so that it means the same as in PostgreSQL: all
 * words, "a phrase", and not -this. The hyphen in "sea-level" only joins two words.
 */
final class BooleanQuery
{
    /** Words that InnoDB does not index. Asking for them would find nothing. */
    private const array NOT_INDEXED = [
        'about', 'are', 'com', 'for', 'from', 'how', 'that', 'the', 'this', 'und', 'was', 'what', 'when', 'where', 'who', 'will', 'with', 'www',
    ];

    private const int SHORTEST = 3;

    /** @return string empty if there is nothing to search for */
    public static function from(string $text): string
    {
        preg_match_all('/(-?)"([^"]*)"|((?<![\p{L}\p{N}_])-|)([\p{L}\p{N}_]+)/u', $text, $parts, PREG_SET_ORDER | PREG_UNMATCHED_AS_NULL);
        $terms = [];

        foreach ($parts as $part) {
            [$excluded, $words] = $part[2] !== null
                ? [$part[1] === '-', trim((string) preg_replace('/[^\p{L}\p{N}_]+/u', ' ', $part[2]))]
                : [$part[3] === '-', (string) $part[4]];

            if ($part[2] !== null && $words !== '') {
                $terms[] = ($excluded ? '-' : '+')."\"$words\"";
            } elseif (mb_strlen($words) >= self::SHORTEST && ! in_array(mb_strtolower($words), self::NOT_INDEXED, true)) {
                $terms[] = ($excluded ? '-' : '+').$words;
            }
        }

        // Only exclusions find nothing.
        return array_any($terms, fn (string $term) => str_starts_with($term, '+')) ? implode(' ', $terms) : '';
    }
}
