<?php

namespace App\Mail\Subscriptions;

use App\Enums\Role;
use App\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_BEFORE_EXPIRY',
    name: 'mailable.subscriptionExpiresSoon.name',
    description: 'mailable.subscriptionExpiresSoon.description',
    to: [Role::Reader],
)]
final class SubscriptionExpiresSoon extends SubscriptionMail {}
