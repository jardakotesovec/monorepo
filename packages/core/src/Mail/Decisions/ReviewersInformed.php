<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\DecisionType;
use Pkp\Core\Enums\EmailLogEvent;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;

/** To the reviewers whose reviews led to the decision. */
#[MailType(
    key: 'EDITOR_DECISION_NOTIFY_REVIEWERS',
    name: 'mailable.decision.notifyReviewer.name',
    description: 'mailable.decision.notifyReviewer.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::Reviewer],
    alternates: true,
    log: EmailLogEvent::EditorToReviewer,
)]
final class ReviewersInformed extends DecisionMail
{
    #[Variable('mailable.decision.notifyReviewer.variable.decisionDescription')]
    public function decisionDescription(): string
    {
        return match ($this->decision->decision->like()) {
            DecisionType::Accept => __('mailable.decision.notifyReviewer.variable.decisionDescription.accept'),
            DecisionType::Decline => __('mailable.decision.notifyReviewer.variable.decisionDescription.decline'),
            DecisionType::RequestRevisions => __('mailable.decision.notifyReviewer.variable.decisionDescription.pendingRevisions'),
            DecisionType::RequestResubmission => __('mailable.decision.notifyReviewer.variable.decisionDescription.resubmit'),
            default => '',
        };
    }
}
