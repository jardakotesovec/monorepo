<?php

namespace App\Listeners;

use App\Events\IssuePublished;
use App\Jobs\TellReadersAboutIssue;
use Pkp\Core\Queries\Audience;

/** A new issue is news for everybody with a role in the journal. */
final readonly class TellReaders
{
    public function __construct(private Audience $audience) {}

    public function handleIssuePublished(IssuePublished $event): void
    {
        if (! $event->notifyReaders) {
            return;
        }

        $event->issue->update(['date_notified' => now()]);
        $this->audience->of($event->issue->context)
            ->each(fn (array $userIds) => TellReadersAboutIssue::dispatch($event->issue, $userIds, $event->actor)->afterCommit());
    }
}
