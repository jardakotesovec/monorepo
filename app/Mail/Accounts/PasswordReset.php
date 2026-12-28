<?php

namespace App\Mail\Accounts;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Mail\Variables\SiteVariables;
use App\Models\Journal;
use App\Models\Site;
use SensitiveParameter;

#[MailType(
    key: 'PASSWORD_RESET_CONFIRM',
    name: 'mailable.passwordResetRequested.name',
    description: 'mailable.passwordResetRequested.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class PasswordReset extends TemplateMail
{
    protected const array SOURCES = [SiteVariables::class];

    public function __construct(?Journal $journal, #[SensitiveParameter] private readonly string $url)
    {
        parent::__construct($journal, new SiteVariables(Site::current()));
    }

    #[Variable('emailTemplate.variable.passwordResetUrl', secret: true)]
    public function passwordResetUrl(): string
    {
        return $this->url;
    }

    #[Variable(secret: true)]
    public function lostPasswordUrl(): string
    {
        return $this->url;
    }
}
