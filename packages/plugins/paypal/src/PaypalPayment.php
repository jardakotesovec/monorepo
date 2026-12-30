<?php

namespace Paypal;

use Pkp\Core\Exceptions\PaymentFailed;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentStep;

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

    public function isConfigured(Context $context): bool
    {
        return $this->accounts->of($context) !== null;
    }

    public function isOnline(): bool
    {
        return true;
    }

    public function begin(OpenPayment $payment, Context $context, User $payer): PaymentStep
    {
        if (config('pkp.sandbox')) {
            throw new PaymentFailed(__('payment.error.sandbox'));
        }

        $client = $this->accounts->of($context) ?? throw new PaymentFailed;

        return PaymentStep::goTo($client->createOrder(
            $payment,
            $payment->payment_type->label(),
            $context->name->best(),
            returnUrl: route('plugins.paypal.capture', [$context, $payment]),
            cancelUrl: route('payment.show', [$context, $payment]),
        ));
    }
}
