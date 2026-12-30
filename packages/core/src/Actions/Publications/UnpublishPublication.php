<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Submissions\FollowPublishing;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\PublicationUnpublished;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;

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
