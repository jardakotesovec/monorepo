<?php

namespace Pkp\Core\Actions\Participants;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Tasks\LeaveTasks;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;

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
