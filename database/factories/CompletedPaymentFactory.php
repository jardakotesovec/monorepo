<?php

namespace Database\Factories;

use App\Enums\PaymentType;
use App\Models\CompletedPayment;
use App\Models\Journal;
use App\Models\Submission;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CompletedPayment> */
final class CompletedPaymentFactory extends Factory
{
    protected $model = CompletedPayment::class;

    public function definition(): array
    {
        return [
            'context_id' => Journal::factory(),
            'user_id' => User::factory(),
            'payment_type' => PaymentType::Publication,
            'assoc_id' => fn (array $attributes) => Submission::factory()->state(['context_id' => $attributes['context_id']]),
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
