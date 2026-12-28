<?php

namespace Tests\Feature\Business;

use App\Extensions\Contracts\PaymentMethod;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\User;
use App\Payments\PaymentStep;

final class OnlineMethod implements PaymentMethod
{
    public function name(): string
    {
        return 'online';
    }

    public function title(): string
    {
        return 'Online';
    }

    public function isConfigured(Journal $journal): bool
    {
        return true;
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function begin(OpenPayment $payment, Journal $journal, User $payer): PaymentStep
    {
        return PaymentStep::goTo("https://pay.example.org/$payment->id?amount={$payment->price()->amount}");
    }
}
