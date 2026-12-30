<?php

namespace Pkp\Core\Listeners;

use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Events\SubmissionStageChanged;
use Pkp\Core\Notifications\Notifier;

/** Nobody is asked for copyedits or galleys any more when the submission has left the stage. */
final readonly class FollowWorkRequests
{
    public function __construct(private Notifier $notifier) {}

    public function handle(SubmissionStageChanged $event): void
    {
        $request = match ($event->from) {
            WorkflowStage::Copyediting => NotificationType::CopyeditAssignment,
            WorkflowStage::Production => NotificationType::LayoutAssignment,
            default => null,
        };

        if ($request) {
            $this->notifier->clear($event->submission, $request);
        }
    }
}
