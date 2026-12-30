<?php

namespace Crossref;

use RuntimeException;

/** Crossref did not answer, or with an error. The message is for the log. */
final class CrossrefUnavailable extends RuntimeException
{
    public function __construct(string $message = 'Crossref cannot be reached.')
    {
        parent::__construct($message);
    }
}
