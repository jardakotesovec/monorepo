<?php

namespace App\Mail\Subscriptions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_PURCHASE_INSTL',
    name: 'mailable.subscriptionPurchaseInstitutional.name',
    description: 'mailable.subscriptionPurchaseInstitutional.description',
    from: [Role::Reader],
    to: [Role::SubscriptionManager],
)]
final class InstitutionalSubscriptionPurchased extends SubscriptionMail
{
    use DescribesInstitution;
}
