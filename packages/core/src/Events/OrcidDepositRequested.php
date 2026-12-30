<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Models\Contributor;
use Pkp\Core\Models\ReviewAssignment;

/** Something published here is to be added to the ORCID record of somebody. */
final readonly class OrcidDepositRequested
{
    use Dispatchable;

    /**
     * @param  Contributor|ReviewAssignment  $work  what they did: wrote a version, or reviewed
     * @param  bool  $isWanted  somebody asked for it, also if it is there already
     */
    public function __construct(public Contributor|ReviewAssignment $work, public bool $isWanted = false) {}
}
