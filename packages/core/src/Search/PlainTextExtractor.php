<?php

namespace Pkp\Core\Search;

use Pkp\Core\Extensions\Contracts\TextExtractor;

final class PlainTextExtractor implements TextExtractor
{
    public function supports(string $mimeType): bool
    {
        return $mimeType === 'text/plain';
    }

    public function extract(string $path, string $mimeType): string
    {
        // Something longer is cut off anyway.
        $text = (string) file_get_contents($path, length: TextExtraction::MAX_BYTES * 2);

        return mb_check_encoding(mb_strcut($text, 0, strlen($text) - 4), 'UTF-8') ? $text : mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
    }
}
