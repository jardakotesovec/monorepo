<?php

namespace App\Mail\Accounts;

use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\TemplateMail;

#[MailType(
    key: 'REVIEWER_REGISTER',
    name: 'mailable.reviewerRegister.name',
    description: 'mailable.reviewerRegister.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor, Role::Assistant],
    to: [Role::Reviewer],
)]
final class ReviewerAccountCreated extends TemplateMail
{
    use InsteadOfPassword;
}
