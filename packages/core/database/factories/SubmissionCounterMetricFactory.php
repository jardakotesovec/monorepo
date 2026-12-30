<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\SubmissionCounterMetric;
use Pkp\Core\Usage\UsageTables;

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
            ...self::numbers(),
        ];
    }

    /** @return array<string, int> all that this application counts. Whoever opens a file has been on the page, and some come back */
    public static function numbers(): array
    {
        return collect(app(UsageTables::class)->counterColumns())->keys()->mapWithKeys(fn (string $column) => [$column => match (true) {
            str_ends_with($column, '_investigations') => 4,
            str_ends_with($column, '_investigations_unique') => 3,
            str_ends_with($column, '_requests') => 2,
            default => 1,
        }])->all();
    }
}
