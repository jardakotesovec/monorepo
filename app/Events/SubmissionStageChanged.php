<?php

namespace App\Events;

use App\Enums\WorkflowStage;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** A submission has entered another stage of the workflow, forwards or back. The new one is in `stage_id`. */
final readonly class SubmissionStageChanged
{
    use Dispatchable, SerializesModels;

    /** @param User|null $actor null if the system did it */
    public function __construct(public Submission $submission, public WorkflowStage $from, public ?User $actor) {}
}
