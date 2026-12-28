<?php

namespace App\Mail\Decisions;

use App\Enums\DecisionType;
use App\Enums\EmailLogEvent;
use App\Enums\Role;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Variable;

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
        return match ($this->decision->decision) {
            DecisionType::Accept => __('mailable.decision.notifyReviewer.variable.decisionDescription.accept'),
            DecisionType::Decline => __('mailable.decision.notifyReviewer.variable.decisionDescription.decline'),
            DecisionType::RequestRevisions => __('mailable.decision.notifyReviewer.variable.decisionDescription.pendingRevisions'),
            DecisionType::RequestResubmission => __('mailable.decision.notifyReviewer.variable.decisionDescription.resubmit'),
            default => '',
        };
    }
}
