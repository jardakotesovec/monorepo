<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

/**
 * Puts a version online, or lets it wait until its date has come. Then PublishDuePublications does it. Not for applications
 * in which it waits for something else.
 */
final readonly class PublishOnDate
{
    use LocksSubmission;

    public function __construct(private SchedulePublication $schedule, private PublishPublication $publish) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $actor) {
            // As it is now, somebody may just have changed the date.
            $this->lockVersions($publication);

            self::waits($publication)
                ? $this->schedule->handle($publication, $actor)
                : $this->publish->handle($publication, $actor);
        });
    }

    /** Whether its date is still to come. */
    public static function waits(Publication $publication): bool
    {
        return $publication->date_published?->isAfter(today()) ?? false;
    }
}
