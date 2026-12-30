<?php

namespace Pkp\Core\Mail\Reviews;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;

/** A message that an editor writes to a reviewer. */
#[MailType(
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    log: EmailLogEvent::EditorToReviewer,
)]
final class MessageToReviewer extends ReviewMail {}
