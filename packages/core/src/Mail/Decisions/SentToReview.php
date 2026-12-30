<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\ReviewMethod;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;

#[MailType(
    key: 'EDITOR_DECISION_SEND_TO_EXTERNAL',
    name: 'mailable.decision.sendExternalReview.notifyAuthor.name',
    description: 'mailable.decision.sendExternalReview.notifyAuthor.description',
    groups: [MailGroup::Submission],
    from: [Role::SectionEditor],
    to: [Role::Author],
    alternates: true,
    log: EmailLogEvent::EditorToAuthor,
)]
final class SentToReview extends DecisionMail
{
    #[Variable('emailTemplate.variable.reviewType')]
    public function reviewTypeDescription(): string
    {
        return match ($this->decision->submission->context->default_review_mode) {
            ReviewMethod::Open => __('emailTemplate.variable.reviewType.open'),
            ReviewMethod::Anonymous => __('emailTemplate.variable.reviewType.anonymous'),
            ReviewMethod::DoubleAnonymous => __('emailTemplate.variable.reviewType.doubleAnonymous'),
        };
    }
}
