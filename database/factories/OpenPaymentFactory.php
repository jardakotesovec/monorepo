<?php

namespace Database\Factories;

use App\Enums\PaymentType;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\User;
use App\Payments\PaymentData;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<OpenPayment> */
final class OpenPaymentFactory extends Factory
{
    protected $model = OpenPayment::class;

    public function definition(): array
    {
        return [
            'payment_data' => fn () => new PaymentData(
                type: PaymentType::PurchaseSubscription,
                journalId: Journal::factory()->create()->id,
                amount: '50.00',
                currency: 'EUR',
                userId: User::factory()->create()->id,
            ),
        ];
    }
}
