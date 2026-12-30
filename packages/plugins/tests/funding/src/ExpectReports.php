<?php

namespace Funding;

use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Pkp\Core\Events\PublicationPublished;

/** Funders want to hear within a year what came out of it. Runs in the queue, after the work is online. */
final class ExpectReports implements ShouldQueueAfterCommit
{
    public function handle(PublicationPublished $event): void
    {
        Grant::of($event->publication->submission)
            ->whereNull(['report_due_date', 'report_date'])
            ->update(['report_due_date' => $event->publication->date_published->addYear()]);
    }
}
