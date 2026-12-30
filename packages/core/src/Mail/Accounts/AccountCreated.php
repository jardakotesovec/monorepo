<?php

namespace Pkp\Core\Mail\Accounts;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;

/** A manager made an account for the recipient. */
#[MailType(
    key: 'USER_REGISTER',
    name: 'mailable.userRegister.name',
    description: 'mailable.userRegister.description',
    from: [Role::SectionEditor],
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class AccountCreated extends TemplateMail
{
    use InsteadOfPassword;
}
