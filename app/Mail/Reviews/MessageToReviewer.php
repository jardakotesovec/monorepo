<?php

namespace App\Mail\Reviews;

use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;

/** A message that an editor writes to a reviewer. */
#[MailType(
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    log: EmailLogEvent::EditorToReviewer,
)]
final class MessageToReviewer extends ReviewMail {}
