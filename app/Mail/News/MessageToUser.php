<?php

namespace App\Mail\News;

use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailType;
use App\Mail\TemplateMail;

/** A message that a manager writes to one user or to everybody with a role. */
#[MailType(
    from: [Role::Manager],
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class MessageToUser extends TemplateMail
{
    use Unsubscribable;
}
