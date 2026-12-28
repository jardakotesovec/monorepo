<?php

namespace App\Extensions\Contracts;

use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\User;
use App\Payments\PaymentStep;

/**
 * A way to pay, e.g. by bank transfer or through PayPal. A journal chooses one.
 *
 * When the money has arrived, call App\Actions\Payments\FulfillPayment, for
 * example in the address that the provider calls. It does its work once,
 * however often it is called. Then send the payer to
 * route('payment.show', [$journal, $id]), which says what comes next.
 */
interface PaymentMethod
{
    /** Stored in the settings of the journal and with every payment. Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    /** Whether the journal has entered what is needed, e.g. its account. */
    public function isConfigured(Journal $journal): bool;

    /** Whether payments arrive here by themselves. Otherwise somebody has to confirm them. */
    public function isOnline(): bool;

    /**
     * The user wants to pay now. Tells them where to go or what to do.
     *
     * Of a method that is not online it is asked for whenever the page of the
     * payment is shown, so there it must not change anything. If the provider
     * does not answer: PaymentFailed.
     */
    public function begin(OpenPayment $payment, Journal $journal, User $payer): PaymentStep;
}
