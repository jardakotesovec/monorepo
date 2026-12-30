<?php

namespace Pkp\Core\Enums;

/** What to show in the list of DOIs. */
enum DoiFilter: string
{
    /** Something is without a DOI that could have one. */
    case NeedsDoi = 'needsDoi';
    case HasDoi = 'hasDoi';

    /** Published, but the agency does not know it. */
    case Unregistered = 'unregistered';
    case Submitted = 'submitted';
    case Registered = 'registered';
    case Error = 'error';
    case Stale = 'stale';

    /** Submitted or under review, and without a DOI so far. The others are listed anyway. */
    case NotAccepted = 'notAccepted';

    /** What readers see, or not yet. */
    case Published = 'published';
    case Unpublished = 'unpublished';

    public function status(): ?DoiStatus
    {
        return match ($this) {
            self::Unregistered => DoiStatus::Unregistered,
            self::Submitted => DoiStatus::Submitted,
            self::Registered => DoiStatus::Registered,
            self::Error => DoiStatus::Error,
            self::Stale => DoiStatus::Stale,
            default => null,
        };
    }
}
