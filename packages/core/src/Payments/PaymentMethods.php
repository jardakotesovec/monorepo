<?php

namespace Pkp\Core\Payments;

use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Support\CurrentContext;

/** The ways to pay that this installation offers. */
final readonly class PaymentMethods
{
    public function __construct(private Extensions $extensions, private CurrentContext $current) {}

    /** @return list<PaymentMethod> */
    public function all(Context $context): array
    {
        return $this->current->run($context, fn () => $this->extensions->all(PaymentMethod::class));
    }

    /** The one that the context takes payments with. Null as long as payments are not set up. */
    public function of(Context $context): ?PaymentMethod
    {
        // Fields of the applications that take payments.
        $name = $context->getAttribute('payment_plugin_name');

        if (! $context->getAttribute('payments_enabled') || blank($name)) {
            return null;
        }

        $method = array_find($this->all($context), fn (PaymentMethod $method) => $method->name() === $name);

        return $method?->isConfigured($context) ? $method : null;
    }

    /** The one for a payment that somebody makes now. */
    public function toPay(OpenPayment $payment, Context $context): PaymentMethod
    {
        if (! $payment->isOpen()) {
            throw new StateConflict('payment_expired', __('payment.error.expired'));
        }

        return $this->of($context) ?? throw new StateConflict('payments_disabled', __('payment.error.notConfigured'));
    }
}
