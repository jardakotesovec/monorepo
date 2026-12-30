<?php

namespace App\Mail\Subscriptions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_PURCHASE_INDL',
    name: 'mailable.subscriptionPurchaseIndividual.name',
    description: 'mailable.subscriptionPurchaseIndividual.description',
    from: [Role::Reader],
    to: [Role::SubscriptionManager],
)]
final class IndividualSubscriptionPurchased extends SubscriptionMail {}
