<?php

namespace App\Mail\Accounts;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Models\Journal;
use SensitiveParameter;

/** Activates a new account that was made in a journal. */
#[MailType(
    key: 'USER_VALIDATE_CONTEXT',
    name: 'mailable.validateEmailContext.name',
    description: 'mailable.validateEmailContext.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class ConfirmEmailForJournal extends TemplateMail
{
    public function __construct(Journal $journal, #[SensitiveParameter] private readonly string $url)
    {
        parent::__construct($journal);

        // Whoever has trouble with it can answer. Without such a contact it comes from the journal, as all others.
        if (filled($journal->support_email)) {
            $this->from($journal->support_email, $journal->support_name);
        }
    }

    #[Variable('emailTemplate.variable.activateUrl', secret: true)]
    public function activateUrl(): string
    {
        return $this->url;
    }
}
