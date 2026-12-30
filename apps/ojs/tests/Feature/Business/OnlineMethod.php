<?php

namespace Tests\Feature\Business;

use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentStep;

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
