<?php

namespace Pkp\Core\Search;

use Pkp\Core\Extensions\Contracts\TextExtractor;
use Pkp\Core\Extensions\Extensions;
use Throwable;

final readonly class TextExtraction
{
    /** PostgreSQL cannot index much more. That is a book of 200 pages. */
    public const int MAX_BYTES = 500_000;

    public function __construct(private Extensions $extensions) {}

    /** Empty if nothing can read the file. An article can be found without its full text, too. */
    public function of(string $path, string $mimeType): string
    {
        $extractor = array_find($this->extensions->all(TextExtractor::class), fn (TextExtractor $extractor) => $extractor->supports($mimeType));

        try {
            return $extractor === null ? '' : self::clean($extractor->extract($path, $mimeType));
        } catch (Throwable $exception) {
            report($exception);

            return '';
        }
    }

    public static function clean(string $text): string
    {
        $text = mb_scrub($text, 'UTF-8');

        return mb_strcut(trim((string) preg_replace('/[\s\x00-\x1F\x7F]+/u', ' ', $text)), 0, self::MAX_BYTES, 'UTF-8');
    }
}
