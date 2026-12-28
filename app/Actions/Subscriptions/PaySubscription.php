<?php

namespace App\Actions\Subscriptions;

use App\Actions\Payments\RequestPayment;
use App\Enums\PaymentType;
use App\Exceptions\StateConflict;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\Subscription;
use App\Models\User;
use App\Payments\PaymentMethods;

/** The user wants to pay for another period, or for a subscription that was not paid yet. */
final readonly class PaySubscription
{
    public function __construct(private PaymentMethods $methods, private RequestPayment $requestPayment) {}

    public function handle(Journal $journal, User $user, Subscription $subscription, ?string $returnUrl): OpenPayment
    {
        if ($this->methods->of($journal) === null) {
            throw new StateConflict('payments_disabled', __('payment.error.notConfigured'));
        }

        $type = match (true) {
            $subscription->isPayable() => PaymentType::PurchaseSubscription,
            $subscription->isRenewable() => PaymentType::RenewSubscription,
            default => throw new StateConflict('not_renewable', __('payment.error.notRenewable')),
        };

        return $this->requestPayment->handle($journal, $user, $type, $subscription->id, $subscription->type->price(), $returnUrl);
    }
}
