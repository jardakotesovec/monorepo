<?php

namespace App\Listeners;

use App\Events\AnnouncementSent;
use App\Events\IssuePublished;
use App\Jobs\TellReadersAboutAnnouncement;
use App\Jobs\TellReadersAboutIssue;
use App\Queries\Audience;

/** News for everybody with a role in the journal. */
final readonly class TellReaders
{
    public function __construct(private Audience $audience) {}

    public function handleIssuePublished(IssuePublished $event): void
    {
        if (! $event->notifyReaders) {
            return;
        }

        $event->issue->update(['date_notified' => now()]);
        $this->audience->of($event->issue->journal)
            ->each(fn (array $userIds) => TellReadersAboutIssue::dispatch($event->issue, $userIds, $event->actor)->afterCommit());
    }

    public function handleAnnouncementSent(AnnouncementSent $event): void
    {
        $this->audience->of($event->announcement->journal)
            ->each(fn (array $userIds) => TellReadersAboutAnnouncement::dispatch($event->announcement, $userIds, $event->actor)->afterCommit());
    }
}
