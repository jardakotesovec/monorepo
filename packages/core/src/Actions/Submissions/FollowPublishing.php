<?php

namespace Pkp\Core\Actions\Submissions;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Actions\Decisions\RecordDecision;
use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\VersionStage;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/**
 * Stage and status of a submission after one of its versions went online or
 * offline: with a final version (see VersionStage::final()) the work is done, and without one it goes
 * on where it was.
 */
final readonly class FollowPublishing
{
    public function __construct(private RecordDecision $record, private UpdateSubmissionStatus $updateStatus) {}

    public function published(Publication $publication, ?User $actor): void
    {
        $submission = $publication->submission;

        if ($publication->version_stage === VersionStage::final() && $submission->stage_id !== WorkflowStage::Done) {
            $this->record->handle($submission, DecisionType::MoveToDone, $actor ?? $this->someManager($submission));
        }

        $this->updateStatus->handle($submission);
    }

    public function unpublished(Submission $submission, ?User $actor): void
    {
        $isOnline = $submission->publications()
            ->where('version_stage', VersionStage::final())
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
        return User::query()->inRole($submission->context, Role::Manager)->orderBy('user_id')->first()
            ?? User::query()->whereHas('memberships', fn (Builder $memberships) => $memberships->active()
                ->whereRelation('userGroup', 'role_id', Role::SiteAdmin))->orderBy('user_id')->firstOrFail();
    }
}
