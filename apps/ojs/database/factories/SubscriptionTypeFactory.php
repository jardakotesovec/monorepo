<?php

namespace Database\Factories;

use App\Enums\SubscriptionFormat;
use App\Models\SubscriptionType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context as Journal;

/** @extends Factory<SubscriptionType> */
final class SubscriptionTypeFactory extends Factory
{
    protected $model = SubscriptionType::class;

    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'cost' => '50.00',
            'currency_code_alpha' => 'EUR',
            'duration' => 12,
            'format' => SubscriptionFormat::Online,
            'name' => ['en' => fake()->words(2, true)],
        ];
    }

    public function institutional(): self
    {
        return $this->state(['institutional' => true]);
    }

    public function neverExpiring(): self
    {
        return $this->state(['duration' => null]);
    }
}
