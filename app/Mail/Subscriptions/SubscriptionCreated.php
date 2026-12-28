<?php

namespace App\Mail\Subscriptions;

use App\Enums\Role;
use App\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_NOTIFY',
    name: 'mailable.subscriptionNotify.name',
    description: 'mailable.subscriptionNotify.description',
    from: [Role::SubscriptionManager],
    to: [Role::Reader],
)]
final class SubscriptionCreated extends SubscriptionMail {}
