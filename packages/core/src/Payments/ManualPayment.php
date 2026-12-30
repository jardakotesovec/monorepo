<?php

namespace Pkp\Core\Payments;

use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;

/**
 * By bank transfer, for example. Somebody confirms that the money has arrived. An application that offers it gives its contexts
 * the field `manual_payment_instructions`.
 */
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

    public function isConfigured(Context $context): bool
    {
        return filled($context->getAttribute('manual_payment_instructions'));
    }

    public function isOnline(): bool
    {
        return false;
    }

    public function begin(OpenPayment $payment, Context $context, User $payer): PaymentStep
    {
        return PaymentStep::read((string) $context->getAttribute('manual_payment_instructions'));
    }
}
