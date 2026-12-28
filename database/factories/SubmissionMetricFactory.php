<?php

namespace Database\Factories;

use App\Enums\UsageFileType;
use App\Enums\UsageType;
use App\Models\Submission;
use App\Models\SubmissionMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubmissionMetric> */
final class SubmissionMetricFactory extends Factory
{
    protected $model = SubmissionMetric::class;

    public function definition(): array
    {
        return [
            'load_id' => 'usage_events_20260101.log',
            'submission_id' => Submission::factory(),
            'context_id' => fn (array $attributes) => Submission::findOrFail($attributes['submission_id'])->context_id,
            'assoc_type' => UsageType::Abstract,
            'date' => '2026-01-01',
            'metric' => 1,
        ];
    }

    public function galley(UsageFileType $fileType = UsageFileType::Pdf): self
    {
        return $this->state(['assoc_type' => UsageType::Galley, 'file_type' => $fileType]);
    }
}
