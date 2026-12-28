<?php

namespace App\Mail\Subscriptions;

use App\Enums\Role;
use App\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_PURCHASE_INDL',
    name: 'mailable.subscriptionPurchaseIndividual.name',
    description: 'mailable.subscriptionPurchaseIndividual.description',
    from: [Role::Reader],
    to: [Role::SubscriptionManager],
)]
final class IndividualSubscriptionPurchased extends SubscriptionMail {}
