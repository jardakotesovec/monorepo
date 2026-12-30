<?php

namespace App\Enums;

use Pkp\Core\Models\Context as Journal;

/** Libraries that keep copies of journals together. The values are part of the addresses of their pages. */
enum PreservationNetwork: string
{
    case Lockss = 'lockss';
    case Clockss = 'clockss';

    public function name(): string
    {
        return strtoupper($this->value);
    }

    /** Whether the journal takes part. */
    public function has(Journal $journal): bool
    {
        return (bool) match ($this) {
            self::Lockss => $journal->enable_lockss,
            self::Clockss => $journal->enable_clockss,
        };
    }

    /** The programs of the network look for exactly this sentence and copy nothing without it. */
    public function permission(): string
    {
        return match ($this) {
            self::Lockss => 'LOCKSS system has permission to collect, preserve, and serve this Archival Unit.',
            self::Clockss => 'CLOCKSS system has permission to ingest, preserve, and serve this Archival Unit.',
        };
    }

    public function url(): string
    {
        return "https://$this->value.org/";
    }
}
