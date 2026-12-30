<?php

namespace Pkp\Core\Listeners;

use Pkp\Core\Events\AnnouncementSent;
use Pkp\Core\Jobs\TellReadersAboutAnnouncement;
use Pkp\Core\Queries\Audience;

/** Tells everybody with a role in the context, if the editor asked for it. */
final readonly class SendAnnouncement
{
    public function __construct(private Audience $audience) {}

    public function handle(AnnouncementSent $event): void
    {
        $this->audience->of($event->announcement->context)
            ->each(fn (array $userIds) => TellReadersAboutAnnouncement::dispatch($event->announcement, $userIds, $event->actor)->afterCommit());
    }
}
