<?php

namespace App\Actions\Participants;

use App\Access\AccessResolver;
use App\Activity\ActivityLog;
use App\Enums\NotificationType;
use App\Enums\Role;
use App\Enums\SubmissionLogEvent;
use App\Events\ParticipantAssigned;
use App\Exceptions\StateConflict;
use App\Models\StageAssignment;
use App\Models\Submission;
use App\Models\User;
use App\Models\UserGroup;
use App\Notifications\Notifier;
use Illuminate\Support\Facades\DB;

/** Lets somebody work on a submission, in one of their roles and in all stages of that role. */
final readonly class AssignParticipant
{
    public function __construct(private AccessResolver $access, private ActivityLog $log, private Notifier $notifier) {}

    /**
     * @param  bool|null  $recommendOnly  only for editors; by default as the group says
     * @param  bool|null  $canChangeMetadata  managers always can; by default as the group says
     * @param  User|null  $actor  null if the system does it
     */
    public function handle(
        Submission $submission,
        User $user,
        UserGroup $group,
        ?bool $recommendOnly = null,
        ?bool $canChangeMetadata = null,
        ?User $actor = null,
    ): StageAssignment {
        return DB::transaction(function () use ($submission, $user, $group, $recommendOnly, $canChangeMetadata, $actor) {
            if ($user->disabled || ! $user->memberships()->active()->where('user_group_id', $group->id)->exists()) {
                throw new StateConflict('not_in_role', __('submission.participant.notInRole'));
            }

            $assignment = StageAssignment::query()->createOrFirst([
                'submission_id' => $submission->id,
                'user_group_id' => $group->id,
                'user_id' => $user->id,
            ], [
                'date_assigned' => now(),
                'recommend_only' => $group->role_id->decides() && ($recommendOnly ?? $group->recommend_only),
                'can_change_metadata' => $group->role_id === Role::Manager || ($canChangeMetadata ?? $group->permit_metadata_edit),
            ]);

            if (! $assignment->wasRecentlyCreated) {
                throw new StateConflict('already_assigned', __('submission.participant.alreadyAssigned'));
            }

            $assignment->setRelations(['submission' => $submission, 'user' => $user, 'userGroup' => $group]);
            $this->access->forget();
            $this->log->recordParticipant($assignment, SubmissionLogEvent::ParticipantAdded, $actor);

            if ($group->role_id->decides()) {
                $this->notifier->clear($submission, NotificationType::EditorAssignmentRequired);
            }

            ParticipantAssigned::dispatch($assignment, $actor);

            return $assignment;
        });
    }
}
