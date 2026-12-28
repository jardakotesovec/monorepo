<?php

namespace App\Payments;

use App\Exceptions\StateConflict;
use App\Extensions\Contracts\PaymentMethod;
use App\Extensions\Extensions;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Support\CurrentJournal;

/** The ways to pay that this installation offers. */
final readonly class PaymentMethods
{
    public function __construct(private Extensions $extensions, private CurrentJournal $current) {}

    /** @return list<PaymentMethod> */
    public function all(Journal $journal): array
    {
        return $this->current->run($journal, fn () => $this->extensions->all(PaymentMethod::class));
    }

    /** The one that the journal takes payments with. Null as long as payments are not set up. */
    public function of(Journal $journal): ?PaymentMethod
    {
        if (! $journal->payments_enabled || blank($journal->payment_plugin_name)) {
            return null;
        }

        $method = array_find($this->all($journal), fn (PaymentMethod $method) => $method->name() === $journal->payment_plugin_name);

        return $method?->isConfigured($journal) ? $method : null;
    }

    /** The one for a payment that somebody makes now. */
    public function toPay(OpenPayment $payment, Journal $journal): PaymentMethod
    {
        if (! $payment->isOpen()) {
            throw new StateConflict('payment_expired', __('payment.error.expired'));
        }

        return $this->of($journal) ?? throw new StateConflict('payments_disabled', __('payment.error.notConfigured'));
    }
}
