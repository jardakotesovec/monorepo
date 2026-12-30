<?php

namespace App\Listeners;

use App\Events\ContentViewed;
use Pkp\Core\Usage\Visit;
use Pkp\Core\Usage\VisitLog;

/** Writes what readers open into the log of the day. */
final readonly class RecordUsage
{
    public function __construct(private VisitLog $log) {}

    public function handle(ContentViewed $event): void
    {
        if ($event->isPublic()) {
            $this->log->add(new Visit($event->journal, $event->type->value, [
                'submissionId' => $event->publication?->submission_id,
                'representationId' => $event->galley?->id,
                'issueId' => $event->issue?->id,
                'issueGalleyId' => $event->issueGalley?->id,
            ], $event->file));
        }
    }
}
