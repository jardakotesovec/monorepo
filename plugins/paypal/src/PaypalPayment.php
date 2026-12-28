<?php

namespace Paypal;

use App\Exceptions\PaymentFailed;
use App\Extensions\Contracts\PaymentMethod;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\User;
use App\Payments\PaymentStep;

/** The payer approves an order at PayPal and comes back to CaptureController, which takes the money. */
final readonly class PaypalPayment implements PaymentMethod
{
    public function __construct(private Accounts $accounts) {}

    public function name(): string
    {
        return 'PaypalPayment';
    }

    public function title(): string
    {
        return 'PayPal';
    }

    public function isConfigured(Journal $journal): bool
    {
        return $this->accounts->of($journal) !== null;
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function begin(OpenPayment $payment, Journal $journal, User $payer): PaymentStep
    {
        if (config('ojs.sandbox')) {
            throw new PaymentFailed(__('payment.error.sandbox'));
        }

        $client = $this->accounts->of($journal) ?? throw new PaymentFailed;

        return PaymentStep::goTo($client->createOrder(
            $payment,
            $payment->payment_type->label(),
            $journal->name->best(),
            returnUrl: route('plugins.paypal.capture', [$journal, $payment]),
            cancelUrl: route('payment.show', [$journal, $payment]),
        ));
    }
}
