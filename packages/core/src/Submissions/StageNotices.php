<?php

namespace Pkp\Core\Submissions;

use Pkp\Core\Access\SubmissionPermission;
use Pkp\Core\Enums\Role;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\StageAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Models\UserGroupStage;

/**
 * Says to the editors what is missing in copyediting and production before the
 * submission can go on. SubmissionQuery::complete() loads what is needed.
 * Where production is the first stage, authors bring the galleys themselves.
 */
final readonly class StageNotices
{
    public function __construct(private User $user) {}

    /** @return list<EditorialNotice> about the present stage */
    public function of(Submission $submission): array
    {
        $stage = $submission->stage_id;

        $access = $this->user->accessTo($submission);

        // Managers who are not assigned leave it to the editors who are.
        if ($submission->status !== SubmissionStatus::Queued || ! $access->isAssignedAs(Role::Manager, Role::SectionEditor)
            || ! $access->has(SubmissionPermission::ManageParticipants, $stage)) {
            return [];
        }

        return match (true) {
            $stage === WorkflowStage::Copyediting && ! $submission->getAttribute('has_copyedited_files') => [$this->isInWork($submission)
                ? new EditorialNotice('awaitingCopyedits', __('notification.type.awaitingCopyedits'))
                : new EditorialNotice('assignCopyeditor', __('notification.type.assignCopyeditors'))],
            $stage === WorkflowStage::Production && $stage !== WorkflowStage::first() && ! $submission->currentPublication?->getAttribute('has_representations') => [$this->isInWork($submission)
                ? new EditorialNotice('awaitingGalleys', __('notification.type.awaitingRepresentations'))
                : new EditorialNotice('assignProductionUser', __('notification.type.assignProductionUser'))],
            default => [],
        };
    }

    /** Somebody is there to do it. */
    private function isInWork(Submission $submission): bool
    {
        return $submission->stageAssignments->contains(
            fn (StageAssignment $assignment) => $assignment->userGroup->role_id === Role::Assistant
                && $assignment->userGroup->stages->contains(fn (UserGroupStage $stage) => $stage->stage_id === $submission->stage_id),
        );
    }
}
