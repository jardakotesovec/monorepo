<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\ContextMetric;

/** @extends Factory<ContextMetric> */
final class ContextMetricFactory extends Factory
{
    protected $model = ContextMetric::class;

    public function definition(): array
    {
        return [
            'load_id' => 'usage_events_20260101.log',
            'context_id' => Context::factory(),
            'date' => '2026-01-01',
            'metric' => 1,
        ];
    }
}
