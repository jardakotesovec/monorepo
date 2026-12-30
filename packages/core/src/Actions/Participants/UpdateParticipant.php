<?php

namespace Pkp\Core\Actions\Participants;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Access\AccessResolver;
use Pkp\Core\Activity\ActivityLog;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\User;

/** Changes what a participant may do. Null leaves it as it is. */
final readonly class UpdateParticipant
{
    public function __construct(private AccessResolver $access, private ActivityLog $log) {}

    public function handle(StageAssignment $participant, User $actor, ?bool $recommendOnly = null, ?bool $canChangeMetadata = null): void
    {
        $group = $participant->userGroup;
        $participant->fill([
            'recommend_only' => $group->role_id->decides() && ($recommendOnly ?? $participant->recommend_only),
            'can_change_metadata' => $group->role_id === Role::Manager || ($canChangeMetadata ?? $participant->can_change_metadata),
        ]);

        if ($participant->isClean()) {
            return;
        }

        DB::transaction(function () use ($participant, $actor) {
            $participant->save();
            $this->log->recordParticipant($participant, SubmissionLogEvent::ParticipantChanged, $actor);
        });

        $this->access->forget();
    }
}
