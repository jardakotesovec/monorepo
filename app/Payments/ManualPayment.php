<?php

namespace App\Payments;

use App\Extensions\Contracts\PaymentMethod;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\User;

/** By bank transfer, for example. Somebody at the journal confirms that the money has arrived. */
final class ManualPayment implements PaymentMethod
{
    /** The name from the time when this was a plugin: it is stored with the payments. */
    public const string NAME = 'ManualPayment';

    public function name(): string
    {
        return self::NAME;
    }

    public function title(): string
    {
        return __('payment.manual');
    }

    public function isConfigured(Journal $journal): bool
    {
        return filled($journal->manual_payment_instructions);
    }

    public function isOnline(): bool
    {
        return false;
    }

    public function begin(OpenPayment $payment, Journal $journal, User $payer): PaymentStep
    {
        return PaymentStep::read((string) $journal->manual_payment_instructions);
    }
}
