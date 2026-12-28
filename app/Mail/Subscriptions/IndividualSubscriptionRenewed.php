<?php

namespace App\Mail\Subscriptions;

use App\Enums\Role;
use App\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_RENEW_INDL',
    name: 'mailable.subscriptionRenewIndividual.name',
    description: 'mailable.subscriptionRenewIndividual.description',
    from: [Role::Reader],
    to: [Role::SubscriptionManager],
)]
final class IndividualSubscriptionRenewed extends SubscriptionMail {}
