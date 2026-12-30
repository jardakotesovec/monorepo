<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Enums\SubmissionStatus;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Publication;
use Pkp\Core\Models\Submission;

/** @extends Factory<Submission> */
final class SubmissionFactory extends Factory
{
    protected $model = Submission::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'locale' => 'en',
            'stage_id' => WorkflowStage::first(),
            'status' => SubmissionStatus::Queued,
            'submission_progress' => '',
            'date_submitted' => now(),
            'date_last_activity' => now(),
            'last_modified' => now(),
        ];
    }

    public function configure(): self
    {
        return $this->afterCreating(function (Submission $submission) {
            $publication = Publication::factory()->for($submission)->create();
            $submission->update(['current_publication_id' => $publication->id]);
        });
    }

    public function draft(): self
    {
        return $this->state(['submission_progress' => 'start', 'date_submitted' => null]);
    }
}
