<?php

namespace App\Actions\Subscriptions;

use App\Enums\PaymentType;
use App\Models\Subscription;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentMethods;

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
