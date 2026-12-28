<?php

namespace App\Listeners;

use App\Enums\PublicationStatus;
use App\Events\JournalAvailabilityChanged;
use App\Events\JournalDeleting;
use App\Events\PublicationPublished;
use App\Events\PublicationUnpublished;
use App\Jobs\UpdateTombstones;
use App\Oai\Tombstones;

final readonly class KeepTombstones
{
    public function __construct(private Tombstones $tombstones) {}

    public function handlePublished(PublicationPublished $event): void
    {
        $this->tombstones->published($event->publication->submission);
    }

    public function handleUnpublished(PublicationUnpublished $event): void
    {
        // What was only scheduled was never harvested.
        if ($event->previousStatus === PublicationStatus::Published) {
            $this->tombstones->unpublished($event->publication, $event->wasCurrent);
        }
    }

    public function handleAvailabilityChanged(JournalAvailabilityChanged $event): void
    {
        UpdateTombstones::dispatch($event->journal->id);
    }

    /** At once, as nothing is left to read afterwards. */
    public function handleJournalDeleting(JournalDeleting $event): void
    {
        $this->tombstones->closed($event->journal);
    }
}
