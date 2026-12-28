<?php

namespace App\Mail\Decisions;

use App\Enums\Role;
use App\Mail\Concerns\Unsubscribable;
use App\Mail\MailGroup;
use App\Mail\MailType;
use App\Mail\Variable;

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
        return $this->decision->decision->rules()->madeLabel($this->decision->submission);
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
