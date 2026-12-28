<?php

namespace App\Actions\Submissions;

use App\Access\AccessResolver;
use App\Actions\Concerns\LocksSubmission;
use App\Actions\Participants\AssignAutomatically;
use App\Actions\Tasks\CreateTask;
use App\Activity\ActivityLog;
use App\Enums\Role;
use App\Enums\SubmissionLogEvent;
use App\Enums\SubmissionStatus;
use App\Events\SubmissionSubmitted;
use App\Exceptions\StateConflict;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Tasks\TaskInput;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Hands a draft in to the journal. From now on the editorial team works with it.
 *
 * Ask SubmissionCheck first whether everything is there.
 */
final readonly class SubmitSubmission
{
    use LocksSubmission;

    public function __construct(
        private AssignAutomatically $assignEditors,
        private CreateTask $createTask,
        private AccessResolver $access,
        private ActivityLog $log,
    ) {}

    /** @param User $user who submits it, usually its author */
    public function handle(Submission $submission, User $user, bool $agreedToCopyright = false): void
    {
        DB::transaction(function () use ($submission, $user, $agreedToCopyright) {
            $this->lock($submission);

            if (! $submission->isDraft() || $submission->status !== SubmissionStatus::Queued) {
                throw new StateConflict('already_submitted', __('submission.alreadySubmitted'));
            }

            $submission->update(['submission_progress' => '', 'date_submitted' => now(), 'last_modified' => now()]);

            $this->log->record($submission, SubmissionLogEvent::Submitted, $user);

            if ($agreedToCopyright) {
                $this->log->record($submission, SubmissionLogEvent::CopyrightAgreed, $user, [
                    'copyright_notice' => $submission->journal->copyright_notice,
                    'username' => $user->username,
                    'user_full_name' => [app()->getLocale() => $user->name()],
                ]);
            }

            $this->restrictAuthors($submission);
            $this->assignEditors->handle($submission);

            if (filled($submission->comments_for_the_editors)) {
                $this->discussComments($submission, $user);
            }

            SubmissionSubmitted::dispatch($submission, $user);
        });
    }

    /** Whether authors can still change the metadata is for their role to say. */
    private function restrictAuthors(Submission $submission): void
    {
        $this->assignments($submission)
            ->filter(fn (StageAssignment $assignment) => $assignment->userGroup->role_id === Role::Author)
            ->each(fn (StageAssignment $assignment) => $assignment->update(['can_change_metadata' => $assignment->userGroup->permit_metadata_edit]));
        $this->access->forget();
    }

    /** What the author has to tell the editors becomes the first discussion. */
    private function discussComments(Submission $submission, User $user): void
    {
        $participants = $this->assignments($submission)
            ->filter(fn (StageAssignment $assignment) => $assignment->userGroup->stages->contains('stage_id', $submission->stage_id))
            ->pluck('user_id')->push($user->id)->unique()->values()->all();

        $this->createTask->handle($submission, $submission->stage_id, new TaskInput(
            title: __('submission.submit.coverNote'),
            text: $submission->comments_for_the_editors,
            participantIds: $participants,
        ), $user);
    }

    /** @return Collection<int, StageAssignment> */
    private function assignments(Submission $submission): Collection
    {
        return $submission->stageAssignments()->with('userGroup.stages')->get();
    }
}
