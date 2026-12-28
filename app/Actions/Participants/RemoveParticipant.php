<?php

namespace App\Actions\Participants;

use App\Access\AccessResolver;
use App\Access\SubmissionPermission;
use App\Actions\Concerns\LocksSubmission;
use App\Actions\Tasks\LeaveTasks;
use App\Activity\ActivityLog;
use App\Enums\Role;
use App\Enums\SubmissionLogEvent;
use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Exceptions\StateConflict;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\Notifier;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Takes somebody off a submission. Its last author stays, because nobody else
 * could answer the editors. If the last editor goes, the managers are asked for
 * another one.
 */
final readonly class RemoveParticipant
{
    use LocksSubmission;

    public function __construct(
        private AccessResolver $access,
        private LeaveTasks $leaveTasks,
        private AskForEditor $askForEditor,
        private ActivityLog $log,
        private Notifier $notifier,
    ) {}

    public function handle(StageAssignment $participant, User $actor): void
    {
        DB::transaction(function () use ($participant, $actor) {
            $submission = $participant->submission()->firstOrFail();
            $this->lock($submission);
            $participant = $submission->stageAssignments()->with('user', 'userGroup')->findOrFail($participant->id);
            $user = $participant->user;
            $role = $participant->userGroup->role_id;

            if ($role === Role::Author && ! $this->othersWith($submission, $participant, Role::Author)) {
                throw new StateConflict('last_author', __('submission.participant.lastAuthor'));
            }

            $participant->delete();
            $this->access->forget();

            $this->log->recordParticipant($participant->setRelation('submission', $submission), SubmissionLogEvent::ParticipantRemoved, $actor);

            // They may still work on it in another role or as a manager.
            $access = $user->accessTo($submission);
            $this->leaveTasks->handle($submission, $user, $actor, array_values(array_filter(
                WorkflowStage::cases(),
                fn (WorkflowStage $stage) => ! $access->has(SubmissionPermission::Discuss, $stage),
            )));

            if ($access->isNone()) {
                $this->notifier->clear($submission, user: $user);
            }

            if ($role->decides() && ! $submission->isDraft() && $submission->status === SubmissionStatus::Queued
                && $submission->stageAssignments()->deciders($submission->stage_id)->doesntExist()) {
                $this->askForEditor->handle($submission);
            }
        });
    }

    private function othersWith(Submission $submission, StageAssignment $participant, Role $role): bool
    {
        return $submission->stageAssignments()
            ->whereKeyNot($participant->id)
            ->whereHas('userGroup', fn (Builder $groups) => $groups->where('role_id', $role))
            ->exists();
    }
}
