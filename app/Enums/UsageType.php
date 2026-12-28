<?php

namespace App\Enums;

/** What a reader opened, stored in the assoc_type column of the usage statistics. */
enum UsageType: int
{
    case Homepage = 256;
    case IssueContents = 259;
    case IssueGalley = 261;
    case Abstract = 1048585;
    case Galley = 515;
    /** A supplementary file. It counts as a view of the article, but not as a request in COUNTER reports. */
    case SupplementaryFile = 531;
    case Jats = 262;

    /** Whether COUNTER reports count it as a request: the full text was opened. */
    public function isCounterRequest(): bool
    {
        return $this === self::Galley || $this === self::Jats;
    }
}
