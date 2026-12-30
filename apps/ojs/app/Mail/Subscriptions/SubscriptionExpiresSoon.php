<?php

namespace App\Mail\Subscriptions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_BEFORE_EXPIRY',
    name: 'mailable.subscriptionExpiresSoon.name',
    description: 'mailable.subscriptionExpiresSoon.description',
    to: [Role::Reader],
)]
final class SubscriptionExpiresSoon extends SubscriptionMail {}
