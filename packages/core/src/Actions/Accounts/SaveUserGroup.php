<?php

namespace Pkp\Core\Actions\Accounts;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Access\SelfLockout;
use Pkp\Core\Auth\Audit;
use Pkp\Core\Auth\AuditEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroup;
use Pkp\Core\Models\UserGroupStage;

/** Creates or changes a role of the context, with the stages it takes part in. */
final readonly class SaveUserGroup
{
    public function __construct(private SelfLockout $lockout, private AccessResolver $access, private Audit $audit) {}

    /**
     * @param  array<string, mixed>  $changes
     * @param  list<WorkflowStage>|null  $stages  null leaves them as they are
     * @param  User|null  $actor  null for a command
     */
    public function handle(UserGroup $group, array $changes, ?array $stages, ?User $actor): void
    {
        $save = function () use ($group, $changes, $stages) {
            $group->patch($changes);

            if ($group->role_id === Role::Manager) {
                $group->permit_metadata_edit = true;
            }

            $isNew = ! $group->exists;
            $permitChanges = $group->isDirty('permit_metadata_edit');
            $group->save();

            if (! $isNew && $permitChanges) {
                // The people who work with this role on submissions already.
                StageAssignment::query()->where('user_group_id', $group->id)
                    ->update(['can_change_metadata' => $group->permit_metadata_edit]);
            }

            $this->audit->record($isNew ? AuditEvent::UserGroupCreated : AuditEvent::UserGroupUpdated, ['userGroupId' => $group->id]);

            if ($stages !== null) {
                $this->saveStages($group, $stages);
            }
        };

        $actor === null ? DB::transaction($save) : $this->lockout->prevent($actor, $group->context, $save);
        $this->access->forget();
    }

    /** @param list<WorkflowStage> $stages */
    private function saveStages(UserGroup $group, array $stages): void
    {
        $present = $group->stages()->whereIn('stage_id', WorkflowStage::configurable())->get();

        foreach ($present->reject(fn (UserGroupStage $row) => in_array($row->stage_id, $stages, true)) as $row) {
            $row->delete();
            $this->audit->record(AuditEvent::UserGroupStageRemoved, ['userGroupId' => $group->id, 'stage' => $row->stage_id->name]);
        }

        foreach ($stages as $stage) {
            if (! $present->contains('stage_id', $stage)) {
                $group->stages()->create(['context_id' => $group->context_id, 'stage_id' => $stage]);
                $this->audit->record(AuditEvent::UserGroupStageAssigned, ['userGroupId' => $group->id, 'stage' => $stage->name]);
            }
        }
    }
}
