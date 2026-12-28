<?php

namespace Database\Factories;

use App\Models\Submission;
use App\Models\SubmissionGeoMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SubmissionGeoMetric> */
final class SubmissionGeoMetricFactory extends Factory
{
    protected $model = SubmissionGeoMetric::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'context_id' => fn (array $attributes) => Submission::findOrFail($attributes['submission_id'])->context_id,
            'country' => 'CZ',
            'month' => 202601,
            'metric' => 2,
            'metric_unique' => 1,
        ];
    }
}
