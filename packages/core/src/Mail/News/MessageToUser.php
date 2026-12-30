<?php

namespace Pkp\Core\Mail\News;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;

/** A message that a manager writes to one user or to everybody with a role. */
#[MailType(
    from: [Role::Manager],
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class MessageToUser extends TemplateMail
{
    use Unsubscribable;
}
