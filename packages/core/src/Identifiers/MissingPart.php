<?php

namespace Pkp\Core\Identifiers;

use RuntimeException;

/** A pattern needs something that the item does not have. */
final class MissingPart extends RuntimeException
{
    /**
     * @param  string  $symbol  e.g. "%x"
     * @param  string|null  $reason  why it is not there, for programs, if the application can say more than that
     * @param  string  $message  the same for people
     */
    public function __construct(public readonly string $symbol, public readonly ?string $reason = null, string $message = '')
    {
        parent::__construct($message ?: "There is nothing for [$symbol].");
    }
}
