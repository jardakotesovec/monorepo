<?php

namespace Pkp\Core\Mail\Accounts;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;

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
