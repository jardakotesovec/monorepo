<?php

namespace App\Mail\Subscriptions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;

#[MailType(
    key: 'SUBSCRIPTION_RENEW_INSTL',
    name: 'mailable.subscriptionRenewInstitutional.name',
    description: 'mailable.subscriptionRenewInstitutional.description',
    from: [Role::Reader],
    to: [Role::SubscriptionManager],
)]
final class InstitutionalSubscriptionRenewed extends SubscriptionMail
{
    use DescribesInstitution;
}
