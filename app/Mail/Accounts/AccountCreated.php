<?php

namespace App\Mail\Accounts;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\TemplateMail;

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
