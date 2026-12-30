<?php

namespace Pkp\Core\Listeners;

use Pkp\Core\Events\ContextAvailabilityChanged;
use Pkp\Core\Events\ContextDeleting;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Jobs\UpdateTombstones;
use Pkp\Core\Oai\Tombstones;

/** Which records are gone after a version went offline is known to the application, see OaiSource. */
final readonly class KeepTombstones
{
    public function __construct(private Tombstones $tombstones) {}

    public function handlePublicationPublished(PublicationPublished $event): void
    {
        $this->tombstones->removeOutdated($event->publication->submission);
    }

    /** An earlier version can have taken its place. */
    public function handlePublicationUnpublished(PublicationUnpublished $event): void
    {
        $this->tombstones->removeOutdated($event->publication->submission()->firstOrFail());
    }

    public function handleContextAvailabilityChanged(ContextAvailabilityChanged $event): void
    {
        UpdateTombstones::dispatch($event->context->id);
    }

    /** At once, as nothing is left to read afterwards. */
    public function handleContextDeleting(ContextDeleting $event): void
    {
        $this->tombstones->closed($event->context);
    }
}
