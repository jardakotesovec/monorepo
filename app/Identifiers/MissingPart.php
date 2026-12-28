<?php

namespace App\Identifiers;

use RuntimeException;

/** A pattern needs something that the item does not have. */
final class MissingPart extends RuntimeException
{
    public function __construct(
        /** E.g. "%v". */
        public readonly string $symbol,
        /** It will be there as soon as the article is in an issue. */
        public readonly bool $needsIssue,
    ) {
        parent::__construct("There is nothing for [$symbol].");
    }
}
