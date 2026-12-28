<?php

namespace App\Listeners;

use App\Enums\PaymentType;
use App\Events\PaymentReceived;
use App\Mail\Subscriptions\IndividualSubscriptionPurchased;
use App\Mail\Subscriptions\IndividualSubscriptionRenewed;
use App\Mail\Subscriptions\InstitutionalSubscriptionPurchased;
use App\Mail\Subscriptions\InstitutionalSubscriptionRenewed;
use App\Models\Subscription;
use App\Payments\ManualPayment;
use Illuminate\Support\Facades\Mail;

/** Whoever looks after the subscriptions hears of those that were paid online, as the journal wants it. */
final class TellAboutSubscriptionPayments
{
    public function handle(PaymentReceived $event): void
    {
        $payment = $event->payment->loadMissing('journal');
        $isRenewal = $payment->payment_type === PaymentType::RenewSubscription;

        // Somebody at the journal has confirmed it, so they know.
        if ($payment->payment_method_plugin_name === ManualPayment::NAME || ! ($isRenewal || $payment->payment_type === PaymentType::PurchaseSubscription)) {
            return;
        }

        $subscription = Subscription::query()->with(['type', 'user'])->findOrFail($payment->assoc_id);
        $isInstitutional = $subscription->type->institutional;
        $setting = 'enable_subscription_online_payment_notification_'.($isRenewal ? 'renew' : 'purchase').($isInstitutional ? '_institutional' : '_individual');

        [$address, $name] = $payment->journal->subscriptionContact();

        if (! $payment->journal->getAttribute($setting) || blank($address)) {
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
