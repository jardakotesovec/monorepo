<?php

namespace App\Listeners;

use App\Models\PublicationFormat;
use App\Oai\FormatsForHarvesters;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Models\Publication;
use Pkp\Core\Oai\Tombstones;

/** Tells harvesters which formats readers do not get any more. */
final readonly class BuryFormats
{
    public function __construct(private Tombstones $tombstones) {}

    /** The new version has formats of its own. */
    public function handlePublished(PublicationPublished $event): void
    {
        $event->publication->submission->publications()->where('status', PublicationStatus::Published)->get()
            ->each($this->bury(...));
    }

    public function handleUnpublished(PublicationUnpublished $event): void
    {
        // What was only scheduled was never harvested.
        if ($event->previousStatus === PublicationStatus::Published) {
            $this->bury($event->publication);
        }
    }

    /** An editor has saved or deleted a format of a book that is online. See PressServiceProvider. */
    public function handleFormat(PublicationFormat $format): void
    {
        $wasOffered = $format->getOriginal('is_available') && $format->getOriginal('is_approved');
        $isOffered = $format->exists && $format->isOffered();

        if ($isOffered && ! $wasOffered) {
            $this->tombstones->removeOutdated($format->publication->submission);
        } elseif ($wasOffered && ! $isOffered && $format->publication->isPublished()) {
            $this->tombstones->bury(FormatsForHarvesters::identifier($format), $format->publication);
        }
    }

    private function bury(Publication $book): void
    {
        $book->publicationFormats()->get()->filter(fn (PublicationFormat $format) => $format->isOffered())
            ->each(fn (PublicationFormat $format) => $this->tombstones->bury(FormatsForHarvesters::identifier($format), $book));
    }
}
