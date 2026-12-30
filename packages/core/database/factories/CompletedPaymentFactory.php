<?php

namespace Pkp\Core\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/**
 * For something that can be paid for in the application, whatever it is. A test that cares gives the type and the assoc_id.
 *
 * @extends Factory<CompletedPayment>
 */
final class CompletedPaymentFactory extends Factory
{
    protected $model = CompletedPayment::class;

    public function definition(): array
    {
        return [
            'context_id' => Context::factory(),
            'user_id' => User::factory(),
            'payment_type' => fn () => array_first(new CompletedPayment()->getCasts()['payment_type']::cases()),
            'amount' => '100.00',
            'currency_code_alpha' => 'EUR',
            'payment_method_plugin_name' => 'ManualPayment',
            'timestamp' => now(),
        ];
    }

    public function waived(): self
    {
        return $this->state(['amount' => '0.00', 'payment_method_plugin_name' => 'Waiver']);
    }
}
