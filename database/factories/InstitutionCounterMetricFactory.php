<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\InstitutionCounterMetric;
use App\Models\Submission;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InstitutionCounterMetric> */
final class InstitutionCounterMetricFactory extends Factory
{
    protected $model = InstitutionCounterMetric::class;

    public function definition(): array
    {
        return [
            'submission_id' => Submission::factory(),
            'context_id' => fn (array $attributes) => Submission::findOrFail($attributes['submission_id'])->context_id,
            'institution_id' => fn (array $attributes) => Institution::factory()->state(['context_id' => $attributes['context_id']]),
            'month' => 202601,
            'metric_investigations' => 4,
            'metric_investigations_unique' => 3,
            'metric_requests' => 2,
            'metric_requests_unique' => 1,
        ];
    }
}
