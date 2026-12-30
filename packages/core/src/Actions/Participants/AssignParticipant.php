<?php

namespace Pkp\Core\Actions\Participants;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Events\ParticipantAssigned;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Notifications\Notifier;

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
