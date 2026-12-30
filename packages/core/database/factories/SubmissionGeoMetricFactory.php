<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionGeoMetric;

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
