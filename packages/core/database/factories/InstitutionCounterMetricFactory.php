<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionCounterMetric;
use Pkp\Core\Models\Submission;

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
            ...SubmissionCounterMetricFactory::numbers(),
        ];
    }
}
