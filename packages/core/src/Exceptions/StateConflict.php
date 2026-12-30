<?php

namespace Pkp\Core\Exceptions;

use RuntimeException;

/**
 * The user may do this, but not in the present state of things: the submission
 * is declined already, the version is published. Answered with 409.
 */
final class StateConflict extends RuntimeException
{
    /** @param string $reason stable, for programs; the message is translated, for people */
    public function __construct(public readonly string $reason, string $message)
    {
        parent::__construct($message);
    }

    /** An order was made for a list that has lost something since then. */
    public static function listChanged(): self
    {
        return new self('list_changed', __('common.saveOrdering.listChanged'));
    }
}
