<?php

namespace Database\Factories;

use App\Enums\SubmissionStatus;
use App\Enums\WorkflowStage;
use App\Models\Journal;
use App\Models\Publication;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Submission> */
final class SubmissionFactory extends Factory
{
    protected $model = Submission::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'locale' => 'en',
            'stage_id' => WorkflowStage::Submission,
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
