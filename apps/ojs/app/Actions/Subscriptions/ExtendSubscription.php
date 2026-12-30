<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use Carbon\CarbonImmutable;

/**
 * Give a subscription another period: it was paid, or a manager renews it.
 *
 * One that is still valid goes on from its end, any other starts today. The
 * first time, somebody at the journal has to check the network of an
 * institution before it can read.
 */
final class ExtendSubscription
{
    public function handle(Subscription $subscription): Subscription
    {
        $type = $subscription->loadMissing('type')->type;
        $isNew = in_array($subscription->status, [SubscriptionStatus::AwaitingManualPayment, SubscriptionStatus::AwaitingOnlinePayment], true);
        $goesOn = ! $isNew && $subscription->date_end !== null && ! $subscription->hasEnded();
        $from = $goesOn ? CarbonImmutable::instance($subscription->date_end) : today();

        $subscription->forceFill([
            'status' => match (true) {
                ! $isNew => $subscription->status,
                $type->institutional => SubscriptionStatus::NeedsApproval,
                default => SubscriptionStatus::Active,
            },
            'date_start' => match (true) {
                $type->neverExpires() => null,
                $goesOn => $subscription->date_start,
                default => today(),
            },
            'date_end' => $type->neverExpires() ? null : $from->addMonthsNoOverflow($type->duration)->startOfDay(),
        ])->save();

        return $subscription;
    }
}
