<?php

namespace App\Mail\Subscriptions;

use App\Enums\Role;
use App\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_AFTER_EXPIRY_LAST',
    name: 'mailable.subscriptionExpiredLast.name',
    description: 'mailable.subscriptionExpiredLast.description',
    to: [Role::Reader],
)]
final class SubscriptionExpiredLastNotice extends SubscriptionMail {}
