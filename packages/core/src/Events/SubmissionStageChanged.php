<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;

/** A submission has entered another stage of the workflow, forwards or back. The new one is in `stage_id`. */
final readonly class SubmissionStageChanged
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Submission $submission, public WorkflowStage $from, public ?User $actor) {}
}
