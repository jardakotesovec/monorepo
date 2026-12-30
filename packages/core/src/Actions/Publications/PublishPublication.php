<?php

namespace Pkp\Core\Actions\Publications;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Publications\Concerns\LocksUnpublished;
use Pkp\Core\Actions\Submissions\FollowPublishing;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Context\ContextIdentity;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\PublicationPublished;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\User;
use Pkp\Core\Publications\DefaultRights;
use Pkp\Core\Publications\VersionNumbers;

/**
 * Puts a version online, at once.
 *
 * Ask PublishingCheck first whether everything is there. This does not, because what was scheduled goes online in any case.
 */
final readonly class PublishPublication
{
    use LocksUnpublished;

    public function __construct(
        private VersionNumbers $versions,
        private DefaultRights $rights,
        private ContextIdentity $identity,
        private FollowPublishing $follow,
        private ActivityLog $log,
    ) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $actor) {
            $submission = $this->lockUnpublished($publication);
            $this->versions->ensure($publication, $submission);

            $publication->fill([
                'status' => PublicationStatus::Published,
                'date_published' => $publication->date_published ?? today(),
                'last_modified' => now(),
            ]);
            $publication->fill($this->rights->missing($publication));
            $this->identity->giveTo($publication, $submission->context);
            $publication->save();

            $submission->update(['last_modified' => now()]);
            $this->follow->published($publication, $actor);
            $this->log->record($submission, SubmissionLogEvent::Published, $actor, message: $submission->publications()->count() > 1
                ? 'publication.event.versionPublished'
                : 'publication.event.published');

            PublicationPublished::dispatch($publication, $actor);
        });
    }
}
