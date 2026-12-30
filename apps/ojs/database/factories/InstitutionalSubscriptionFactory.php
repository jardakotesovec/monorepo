<?php

namespace Database\Factories;

use App\Models\InstitutionalSubscription;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Institution;

/** @extends Factory<InstitutionalSubscription> */
final class InstitutionalSubscriptionFactory extends Factory
{
    protected $model = InstitutionalSubscription::class;

    public function definition(): array
    {
        return [
            'subscription_id' => fn () => Subscription::factory()
                ->for($journal = Journal::factory()->create())
                ->for(SubscriptionType::factory()->institutional()->for($journal), 'type'),
            'institution_id' => fn (array $attributes) => Institution::factory()
                ->state(['context_id' => Subscription::findOrFail($attributes['subscription_id'])->journal_id]),
            'domain' => fake()->unique()->domainName(),
            'mailing_address' => fake()->address(),
        ];
    }
}
