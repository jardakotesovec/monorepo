<?php

namespace App\Actions\Publications;

use App\Actions\Concerns\LocksSubmission;
use App\Actions\Submissions\FollowPublishing;
use App\Activity\ActivityLog;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionLogEvent;
use App\Events\PublicationUnpublished;
use App\Exceptions\StateConflict;
use App\Models\Publication;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Takes a version offline, or ends its waiting for an issue. Published again, it is what it was before. */
final readonly class UnpublishPublication
{
    use LocksSubmission;

    public function __construct(private FollowPublishing $follow, private ActivityLog $log) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $actor) {
            $submission = $this->lockVersions($publication);
            $previous = $publication->status;
            $wasCurrent = $submission->current_publication_id === $publication->id;

            if (! $previous->isLocked()) {
                throw new StateConflict('not_published', __('api.publication.403.alreadyUnpublished'));
            }

            $publication->update(['status' => PublicationStatus::Queued, 'last_modified' => now()]);
            $submission->update(['last_modified' => now()]);
            $this->follow->unpublished($submission, $actor);
            $this->log->record($submission, SubmissionLogEvent::Unpublished, $actor, message: $submission->publications()->count() > 1
                ? 'publication.event.versionUnpublished'
                : 'publication.event.unpublished');

            PublicationUnpublished::dispatch($publication, $previous, $wasCurrent, $actor);
        });
    }
}
