<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentData;

/**
 * For something that can be paid for in the application, whatever it is. A test that cares gives the payment_data.
 *
 * @extends Factory<OpenPayment>
 */
final class OpenPaymentFactory extends Factory
{
    protected $model = OpenPayment::class;

    public function definition(): array
    {
        return [
            'payment_data' => fn () => new PaymentData(
                type: array_first(new OpenPayment()->getCasts()['payment_type']::cases()),
                contextId: Context::factory()->create()->id,
                amount: '50.00',
                currency: 'EUR',
                userId: User::factory()->create()->id,
            ),
        ];
    }
}
