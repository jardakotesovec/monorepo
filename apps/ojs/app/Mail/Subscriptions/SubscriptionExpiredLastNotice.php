<?php

namespace App\Mail\Subscriptions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_AFTER_EXPIRY_LAST',
    name: 'mailable.subscriptionExpiredLast.name',
    description: 'mailable.subscriptionExpiredLast.description',
    to: [Role::Reader],
)]
final class SubscriptionExpiredLastNotice extends SubscriptionMail {}
