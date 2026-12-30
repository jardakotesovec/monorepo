<?php

namespace Pkp\Core\Extensions\Contracts;

use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentStep;

/**
 * A way to pay, e.g. by bank transfer or through PayPal. A context chooses one.
 *
 * When the money has arrived, call Pkp\Core\Actions\Payments\FulfillPayment, for
 * example in the address that the provider calls. It does its work once,
 * however often it is called. Then send the payer to
 * route('payment.show', [$context, $id]), which says what comes next.
 */
interface PaymentMethod
{
    /** Stored in the settings of the context and with every payment. Never change it. */
    public function name(): string;

    /** For people. */
    public function title(): string;

    /** Whether the context has entered what is needed, e.g. its account. */
    public function isConfigured(Context $context): bool;

    /** Whether payments arrive here by themselves. Otherwise somebody has to confirm them. */
    public function isOnline(): bool;

    /**
     * The user wants to pay now. Tells them where to go or what to do.
     *
     * Of a method that is not online it is asked for whenever the page of the
     * payment is shown, so there it must not change anything. If the provider
     * does not answer: PaymentFailed.
     */
    public function begin(OpenPayment $payment, Context $context, User $payer): PaymentStep;
}
