<?php

namespace Database\Factories;

use App\Models\Issue;
use App\Models\IssueMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IssueMetric> */
final class IssueMetricFactory extends Factory
{
    protected $model = IssueMetric::class;

    public function definition(): array
    {
        return [
            'load_id' => 'usage_events_20260101.log',
            'issue_id' => Issue::factory(),
            'context_id' => fn (array $attributes) => Issue::findOrFail($attributes['issue_id'])->journal_id,
            'date' => '2026-01-01',
            'metric' => 1,
        ];
    }
}
