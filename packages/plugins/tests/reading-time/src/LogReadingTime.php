<?php

namespace ReadingTime;

use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\PublicationPublished;

/** Keeps in the history of the submission what readers were told at that time. */
final readonly class LogReadingTime
{
    public function __construct(private ActivityLog $log) {}

    public function handle(PublicationPublished $event): void
    {
        $readingTime = $event->publication->getAttribute('reading_time');

        if (filled($readingTime)) {
            $this->log->record($event->publication->submission, SubmissionLogEvent::PluginEvent, $event->actor,
                ['data' => ['readingTime' => $readingTime]], 'plugins.readingTime.log.published');
        }
    }
}
