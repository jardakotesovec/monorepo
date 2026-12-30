<?php

namespace App\Mail\Subscriptions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_RENEW_INDL',
    name: 'mailable.subscriptionRenewIndividual.name',
    description: 'mailable.subscriptionRenewIndividual.description',
    from: [Role::Reader],
    to: [Role::SubscriptionManager],
)]
final class IndividualSubscriptionRenewed extends SubscriptionMail {}
