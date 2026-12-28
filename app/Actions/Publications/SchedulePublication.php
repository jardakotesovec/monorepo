<?php

namespace App\Actions\Publications;

use App\Actions\Submissions\UpdateSubmissionStatus;
use App\Activity\ActivityLog;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionLogEvent;
use App\Events\PublicationScheduled;
use App\Exceptions\StateConflict;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Lets a version wait for its issue. Part of PublishPublication, which has checked the state and locked the submission. */
final readonly class SchedulePublication
{
    public function __construct(private UpdateSubmissionStatus $updateStatus, private ActivityLog $log) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        if ($publication->issue_id === null) {
            throw new StateConflict('no_issue', __('publication.required.issue'));
        }

        if ($publication->status === PublicationStatus::Scheduled) {
            throw new StateConflict('already_scheduled', __('publication.alreadyScheduled'));
        }

        DB::transaction(function () use ($publication, $actor) {
            $submission = $publication->submission;
            $publication->fill(['status' => PublicationStatus::Scheduled, 'last_modified' => now()])->save();

            $this->updateStatus->handle($submission);
            $this->log->record($submission, SubmissionLogEvent::Published, $actor, message: $submission->publications()->count() > 1
                ? 'publication.event.versionScheduled'
                : 'publication.event.scheduled');

            PublicationScheduled::dispatch($publication, $actor);
        });
    }
}
