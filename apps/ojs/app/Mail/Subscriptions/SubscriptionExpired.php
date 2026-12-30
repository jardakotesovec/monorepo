<?php

namespace App\Mail\Subscriptions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_AFTER_EXPIRY',
    name: 'mailable.subscriptionExpired.name',
    description: 'mailable.subscriptionExpired.description',
    to: [Role::Reader],
)]
final class SubscriptionExpired extends SubscriptionMail {}
