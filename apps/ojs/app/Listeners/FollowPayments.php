<?php

namespace App\Listeners;

use App\Actions\Subscriptions\ExtendSubscription;
use App\Enums\PaymentType;
use App\Mail\Subscriptions\IndividualSubscriptionPurchased;
use App\Mail\Subscriptions\IndividualSubscriptionRenewed;
use App\Mail\Subscriptions\InstitutionalSubscriptionPurchased;
use App\Mail\Subscriptions\InstitutionalSubscriptionRenewed;
use App\Models\Subscription;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Actions\Payments\ClosePaymentRequests;
use Pkp\Core\Events\PaymentReceived;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Payments\ManualPayment;

/** Gives the user what they paid for. An article or issue needs nothing: Access looks for the payment itself. */
final readonly class FollowPayments
{
    public function __construct(private ExtendSubscription $extendSubscription, private ClosePaymentRequests $closeRequests) {}

    public function handle(PaymentReceived $event): void
    {
        $payment = $event->payment;

        if ($payment->payment_type->itemClass() === Subscription::class) {
            $subscription = Subscription::query()->with(['type', 'user'])->where('journal_id', $payment->context_id)->find($payment->assoc_id)
                ?? throw new StateConflict('subscription_deleted', __('payment.notFound'));
            $this->tellOffice($payment, $this->extendSubscription->handle($subscription));
        }

        // Several authors can have been asked for the same publication fee.
        if ($payment->payment_type === PaymentType::Publication) {
            $this->closeRequests->handle(PaymentType::Publication, $payment->assoc_id);
        }
    }

    /** Whoever looks after the subscriptions hears of those that were paid online, as the journal wants it. */
    private function tellOffice(CompletedPayment $payment, Subscription $subscription): void
    {
        // Somebody at the journal has confirmed it, so they know.
        if ($payment->payment_method_plugin_name === ManualPayment::NAME) {
            return;
        }

        $isRenewal = $payment->payment_type === PaymentType::RenewSubscription;
        $isInstitutional = $subscription->type->institutional;
        $setting = 'enable_subscription_online_payment_notification_'.($isRenewal ? 'renew' : 'purchase').($isInstitutional ? '_institutional' : '_individual');

        [$address, $name] = Subscription::contactIn($payment->context);

        if (! $payment->context->getAttribute($setting) || blank($address)) {
            return;
        }

        $mail = match (true) {
            $isRenewal && $isInstitutional => new InstitutionalSubscriptionRenewed($subscription),
            $isRenewal => new IndividualSubscriptionRenewed($subscription),
            $isInstitutional => new InstitutionalSubscriptionPurchased($subscription),
            default => new IndividualSubscriptionPurchased($subscription),
        };

        Mail::to($address, $name)->send($mail);
    }
}
