<?php

namespace Pkp\Core\Enums;

/** State of one version, stored in publications.status. */
enum PublicationStatus: int
{
    case Queued = 1;
    case Published = 3;
    case Declined = 4;
    /** Goes online together with its issue. */
    case Scheduled = 5;

    /** The content is fixed for authors from here on. */
    public function isLocked(): bool
    {
        return in_array($this, [self::Published, self::Scheduled], true);
    }
}
