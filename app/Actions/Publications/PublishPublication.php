<?php

namespace App\Actions\Publications;

use App\Actions\Concerns\LocksSubmission;
use App\Actions\Submissions\FollowPublishing;
use App\Activity\ActivityLog;
use App\Enums\IssueAssignment;
use App\Enums\PublicationStatus;
use App\Enums\SubmissionLogEvent;
use App\Enums\SubmissionStatus;
use App\Enums\VersionStage;
use App\Events\PublicationPublished;
use App\Exceptions\StateConflict;
use App\Journal\JournalIdentity;
use App\Models\Issue;
use App\Models\Publication;
use App\Models\User;
use App\Publications\DefaultRights;
use App\Publications\VersionNumbers;
use Illuminate\Support\Facades\DB;

/**
 * Puts a version online, or if the editor chose that it waits for its issue,
 * schedules it.
 *
 * Ask PublishingCheck first whether everything is there. This does not, because
 * what is scheduled goes online with its issue in any case.
 */
final readonly class PublishPublication
{
    use LocksSubmission;

    public function __construct(
        private SchedulePublication $schedule,
        private VersionNumbers $versions,
        private DefaultRights $rights,
        private JournalIdentity $identity,
        private FollowPublishing $follow,
        private ActivityLog $log,
    ) {}

    public function handle(Publication $publication, ?User $actor): void
    {
        DB::transaction(function () use ($publication, $actor) {
            // If the issue is being published at this moment, it would not find the article any more. In the order of PublishIssue.
            Issue::lockRow($publication->issue_id);
            $submission = $this->lockVersions($publication);

            match (true) {
                $submission->isDraft() => throw new StateConflict('submission_incomplete', __('editor.submission.workflowDecision.incomplete')),
                $submission->status === SubmissionStatus::Declined => throw new StateConflict('submission_declined', __('publication.required.declined')),
                $publication->isPublished() => throw new StateConflict('already_published', __('api.publication.403.alreadyPublished')),
                default => null,
            };

            if ($publication->version_stage === null) {
                $publication->fill($this->versions->next($submission, VersionStage::VersionOfRecord, isMinor: false));
            }

            if ($publication->issueAssignment() === IssueAssignment::WithIssue) {
                $this->schedule->handle($publication, $actor);

                return;
            }

            $publication->fill([
                'status' => PublicationStatus::Published,
                'date_published' => $publication->date_published ?? today(),
                'last_modified' => now(),
            ]);
            $publication->fill($this->rights->missing($publication));
            $this->identity->giveTo($publication, $submission->journal);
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
