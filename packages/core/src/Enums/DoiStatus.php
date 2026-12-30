<?php

namespace Pkp\Core\Enums;

/** How far a DOI is with the registration agency. */
enum DoiStatus: int
{
    case Unregistered = 1;
    /** Sent, the agency has not answered yet. */
    case Submitted = 2;
    case Registered = 3;
    case Error = 4;
    /** Registered, but the metadata has changed since. */
    case Stale = 5;

    /** @return list<self> */
    public static function depositable(): array
    {
        return [self::Unregistered, self::Error, self::Stale];
    }
}
