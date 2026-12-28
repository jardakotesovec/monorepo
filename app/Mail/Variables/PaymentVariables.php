<?php

namespace App\Mail\Variables;

use App\Enums\PaymentType;
use App\Mail\Variable;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\Subscription;

final class PaymentVariables extends Variables
{
    public function __construct(private readonly OpenPayment $payment, Journal $journal)
    {
        parent::__construct($journal);
    }

    #[Variable('emailTemplate.variable.queuedPayment.itemName')]
    public function paymentName(): string
    {
        $data = $this->payment->payment_data;
        $subscription = in_array($data->type, [PaymentType::PurchaseSubscription, PaymentType::RenewSubscription], true)
            ? Subscription::query()->with('type')->find($data->itemId)
            : null;

        return $data->type->label().($subscription === null ? '' : " ({$subscription->type->name})");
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
