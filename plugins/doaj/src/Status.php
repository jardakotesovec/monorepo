<?php

namespace Doaj;

/** What the journal knows about an article at DOAJ. */
enum Status: string
{
    /** Stands for the missing setting, and is never stored. */
    case NotDeposited = 'notDeposited';

    /** It waits in the queue. */
    case Submitted = 'submitted';

    case Registered = 'registered';

    /** Somebody has registered it in another way. */
    case MarkedRegistered = 'markedRegistered';

    /** It was changed since, or is not online any more. */
    case NeedsSync = 'stale';

    case Failed = 'error';

    public function label(): string
    {
        return __(match ($this) {
            self::NotDeposited => 'plugins.importexport.common.status.notDeposited',
            self::Submitted => 'plugins.importexport.common.status.submitted',
            self::Registered => 'plugins.importexport.common.status.registered',
            self::MarkedRegistered => 'plugins.importexport.common.status.markedRegistered',
            self::NeedsSync => 'plugins.importexport.common.status.stale',
            self::Failed => 'plugins.importexport.common.status.error',
        });
    }

    /** Whether DOAJ has a record that a change has to reach. */
    public function isKnownToDoaj(): bool
    {
        return in_array($this, [self::Registered, self::MarkedRegistered, self::NeedsSync], true);
    }
}
