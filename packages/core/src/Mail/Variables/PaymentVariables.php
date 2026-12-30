<?php

namespace Pkp\Core\Mail\Variables;

use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;

final class PaymentVariables extends Variables
{
    public function __construct(private readonly OpenPayment $payment, Context $context)
    {
        parent::__construct($context);
    }

    #[Variable('emailTemplate.variable.queuedPayment.itemName')]
    public function paymentName(): string
    {
        return $this->payment->payment_data->type->describe($this->payment->payment_data->itemId);
    }

    #[Variable('emailTemplate.variable.queuedPayment.itemCost')]
    public function paymentAmount(): string
    {
        return $this->payment->payment_data->amount;
    }

    #[Variable('emailTemplate.variable.queuedPayment.itemCurrencyCode')]
    public function paymentCurrencyCode(): string
    {
        return (string) $this->payment->payment_data->currency;
    }
}
