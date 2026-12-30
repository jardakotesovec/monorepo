<?php

namespace Pkp\Core\Mail\Decisions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\Concerns\Unsubscribable;
use Pkp\Core\Mail\MailGroup;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Variable;

/** To the editors who decide. */
#[MailType(
    key: 'EDITOR_RECOMMENDATION',
    name: 'mailable.decision.recommendation.notifyEditors.name',
    description: 'mailable.decision.recommendation.notifyEditors.description',
    groups: [MailGroup::Review],
    from: [Role::SectionEditor],
    to: [Role::SectionEditor],
    alternates: true,
)]
final class RecommendationMade extends DecisionMail
{
    use ReviewerComments, Unsubscribable;

    #[Variable('emailTemplate.variable.recommendation')]
    public function recommendation(): string
    {
        return $this->decision->rules()->madeLabel($this->decision->submission);
    }

    #[Variable]
    public function editors(): string
    {
        return $this->recipientNames();
    }

    protected function footerKey(): string
    {
        return 'emails.footer.unsubscribe.discussion';
    }
}
