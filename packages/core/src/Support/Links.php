<?php

namespace Pkp\Core\Support;

use Illuminate\Support\Str;

/** Makes links of the addresses in a text, for texts in which people do not write any. They open in a new tab. */
final class Links
{
    /** In this order: links and tags, which stay as they are, web addresses, and DOIs. */
    private const string PATTERN = '~<a\b.*?</a>|<[^>]*>|(?<url>https?://[^\s<>"]+)|(?<doi>\b10\.\d{4,9}/[^\s<>"]+)~is';

    /** @param string $html clean HTML */
    public static function add(string $html): string
    {
        return preg_replace_callback(self::PATTERN, function (array $match) {
            $address = $match['url'] ?? null ?: $match['doi'] ?? null;

            if (blank($address)) {
                return $match[0];
            }

            $address = self::withoutEnd($address);
            $url = blank($match['url'] ?? null) ? "https://doi.org/$address" : $address;

            return '<a href="'.e($url, false).'" target="_blank">'.$address.'</a>'.Str::substr($match[0], Str::length($address));
        }, $html) ?? $html;
    }

    /** What ends the sentence does not belong to the address, nor a bracket that was opened before it. */
    private static function withoutEnd(string $address): string
    {
        do {
            $before = $address;
            // The semicolon of "&gt;" is not one of the sentence.
            $address = preg_replace('/(?:&quot;|&#3[49];|(?<!&gt|&lt|&amp);|[.,:!?\'"])$/', '', $address);

            foreach (['(' => ')', '[' => ']', '&lt;' => '&gt;'] as $open => $close) {
                if (str_ends_with($address, $close) && substr_count($address, $close) > substr_count($address, $open)) {
                    $address = substr($address, 0, -strlen($close));
                }
            }
        } while ($address !== $before);

        return $address;
    }
}
