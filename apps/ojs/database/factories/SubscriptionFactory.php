<?php

namespace Database\Factories;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;

/** @extends Factory<Subscription> */
final class SubscriptionFactory extends Factory
{
    protected $model = Subscription::class;

    public function definition(): array
    {
        return [
            'journal_id' => Journal::factory(),
            'type_id' => fn (array $attributes) => SubscriptionType::factory()->state(['journal_id' => $attributes['journal_id']]),
            'user_id' => User::factory(),
            'status' => SubscriptionStatus::Active,
            'date_start' => today()->subMonth(),
            'date_end' => today()->addMonths(11)->endOfDay(),
        ];
    }

    public function ended(): self
    {
        return $this->state(['date_start' => today()->subMonths(13), 'date_end' => today()->subMonth()->endOfDay()]);
    }
}
