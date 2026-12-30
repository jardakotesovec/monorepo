<?php

namespace App\Listeners;

use App\Oai\PreprintsForHarvesters;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Oai\Tombstones;

/** Tells harvesters that a preprint went offline, unless an earlier version has taken its place. */
final readonly class BuryPreprint
{
    public function __construct(private Tombstones $tombstones) {}

    public function handle(PublicationUnpublished $event): void
    {
        // What was only scheduled was never harvested.
        if ($event->wasCurrent && $event->previousStatus === PublicationStatus::Published) {
            $this->tombstones->bury(PreprintsForHarvesters::identifier($event->publication->submission_id), $event->publication);
        }
    }
}
