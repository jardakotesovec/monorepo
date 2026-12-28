<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionCounterMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubmissionCounterMetric> */
final class SubmissionCounterMetricFactory extends Factory
{
    protected $model = SubmissionCounterMetric::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'context_id' => fn (array $attributes) => Submission::findOrFail($attributes['submission_id'])->context_id,
            'month' => 202601,
            'metric_investigations' => 4,
            'metric_investigations_unique' => 3,
            'metric_requests' => 2,
            'metric_requests_unique' => 1,
        ];
    }
}
