<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\Concerns\LocksUnpublished;
use Pkp\Core\Actions\Submissions\UpdateSubmissionStatus;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\PublicationScheduled;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\VersionNumbers;

/** Lets a version wait. What for, and who publishes it then, is the business of the application. */
final readonly class SchedulePublication
{
    use LocksUnpublished;

    public function __construct(private VersionNumbers $versions, private UpdateSubmissionStatus $updateStatus, private ActivityLog $log) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $actor) {
            $submission = $this->lockUnpublished($publication);

            if ($publication->status === PublicationStatus::Scheduled) {
                throw new StateConflict('already_scheduled', __('publication.alreadyScheduled'));
            }

            $this->versions->ensure($publication, $submission);
            $publication->fill(['status' => PublicationStatus::Scheduled, 'last_modified' => now()])->save();

            $this->updateStatus->handle($submission);
            $this->log->record($submission, SubmissionLogEvent::Published, $actor, message: $submission->publications()->count() > 1
                ? 'publication.event.versionScheduled'
                : 'publication.event.scheduled');

            PublicationScheduled::dispatch($publication, $actor);
        });
    }
}
