<?php

namespace App\Listeners;

use Pkp\Core\Actions\Publications\UnpublishPublication;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Events\PublicationScheduled;
use Pkp\Core\Events\PublicationUnpublished;

/** Only moderators take a preprint offline, so its authors do not post it again, see Posting. A moderator can. */
final readonly class RememberTakenOffline
{
    public function __construct(private UnpublishPublication $unpublish) {}

    public function handleUnpublished(PublicationUnpublished $event): void
    {
        $event->publication->submission->update(['taken_offline' => true]);

        // One that waits for its date would bring the preprint back. If there are more, the event of this one takes care of the next.
        $waiting = $event->publication->submission->publications()->where('status', PublicationStatus::Scheduled)->first();
        $waiting && $this->unpublish->handle($waiting, $event->actor);
    }

    public function handlePublished(PublicationPublished|PublicationScheduled $event): void
    {
        $event->publication->submission->update(['taken_offline' => false]);
    }
}
