<?php

namespace App\Enums;

/** Whether a subscription counts, stored in subscriptions.status. Only active ones give access. */
enum SubscriptionStatus: int
{
    case Active = 1;
    case NeedsInformation = 2;
    case NeedsApproval = 3;
    case AwaitingManualPayment = 4;
    case AwaitingOnlinePayment = 5;
    case Other = 16;

    public function label(): string
    {
        return __(match ($this) {
            self::Active => 'subscriptions.status.active',
            self::NeedsInformation => 'subscriptions.status.needsInformation',
            self::NeedsApproval => 'subscriptions.status.needsApproval',
            self::AwaitingManualPayment => 'subscriptions.status.awaitingManualPayment',
            self::AwaitingOnlinePayment => 'subscriptions.status.awaitingOnlinePayment',
            // The notes that explain it are not for subscribers.
            self::Other => 'subscriptions.inactive',
        });
    }

    /** What has to happen until it counts. */
    public function explanation(): ?string
    {
        return match ($this) {
            self::NeedsInformation => __('user.subscriptions.status.needsInformationDescription'),
            self::NeedsApproval => __('user.subscriptions.status.needsApprovalDescription'),
            self::AwaitingManualPayment => __('user.subscriptions.status.awaitingManualPaymentDescription'),
            self::AwaitingOnlinePayment => __('user.subscriptions.status.awaitingOnlinePaymentDescription'),
            self::Active, self::Other => null,
        };
    }

    public function isAwaitingPayment(): bool
    {
        return $this === self::AwaitingManualPayment || $this === self::AwaitingOnlinePayment;
    }
}
