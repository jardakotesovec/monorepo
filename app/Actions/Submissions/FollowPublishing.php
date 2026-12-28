<?php

namespace App\Actions\Submissions;

use App\Actions\Decisions\RecordDecision;
use App\Enums\DecisionType;
use App\Enums\PublicationStatus;
use App\Enums\Role;
use App\Enums\VersionStage;
use App\Enums\WorkflowStage;
use App\Models\Publication;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Stage and status of a submission after one of its versions went online or
 * offline: with a version of record the work is done, and without one it goes
 * on where it was.
 */
final readonly class FollowPublishing
{
    public function __construct(private RecordDecision $record, private UpdateSubmissionStatus $updateStatus) {}

    public function published(Publication $publication, ?User $actor): void
    {
        $submission = $publication->submission;

        if ($publication->version_stage === VersionStage::VersionOfRecord && $submission->stage_id !== WorkflowStage::Done) {
            $this->record->handle($submission, DecisionType::MoveToDone, $actor ?? $this->someManager($submission));
        }

        $this->updateStatus->handle($submission);
    }

    public function unpublished(Submission $submission, ?User $actor): void
    {
        $isOnline = $submission->publications()
            ->where('version_stage', VersionStage::VersionOfRecord)
            ->where('status', PublicationStatus::Published)
            ->exists();

        if (! $isOnline && $submission->stage_id === WorkflowStage::Done) {
            $this->record->handle($submission, DecisionType::ReturnToWorkflow, $actor ?? $this->someManager($submission));
        }

        $this->updateStatus->handle($submission);
    }

    /** A decision is always somebody's, also if the system takes it. */
    private function someManager(Submission $submission): User
    {
        return User::query()->inRole($submission->journal, Role::Manager)->orderBy('user_id')->first()
            ?? User::query()->whereHas('memberships', fn (Builder $memberships) => $memberships->active()
                ->whereRelation('userGroup', 'role_id', Role::SiteAdmin))->orderBy('user_id')->firstOrFail();
    }
}
