<?php

namespace Database\Factories;

use App\Models\Journal;
use App\Models\JournalMetric;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<JournalMetric> */
final class JournalMetricFactory extends Factory
{
    protected $model = JournalMetric::class;

    public function definition(): array
    {
        return [
            'load_id' => 'usage_events_20260101.log',
            'context_id' => Journal::factory(),
            'date' => '2026-01-01',
            'metric' => 1,
        ];
    }
}
