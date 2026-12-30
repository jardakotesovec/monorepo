<?php

namespace Pkp\Core\Enums;

/** Stored in notifications.level. */
enum NotificationLevel: int
{
    /** A short message about something the user just did. */
    case Trivial = 1;

    /** A notice, e.g. about the state of a submission. */
    case Normal = 2;

    /** Shown in the user's list of notifications until it is read. */
    case Task = 3;
}
