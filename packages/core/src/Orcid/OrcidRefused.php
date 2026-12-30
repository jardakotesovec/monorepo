<?php

namespace Pkp\Core\Orcid;

use RuntimeException;

/** ORCID did not do what was asked, and asking again would not help. The message is for people. */
final class OrcidRefused extends RuntimeException
{
    public function __construct(
        string $message,
        /** The person has taken back their permission. */
        public readonly bool $isAccessLost = false,
        /** What was to be changed is not on the record any more. */
        public readonly bool $isGone = false,
    ) {
        parent::__construct($message);
    }
}
