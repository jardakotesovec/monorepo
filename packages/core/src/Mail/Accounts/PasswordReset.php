<?php

namespace Pkp\Core\Mail\Accounts;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\SiteVariables;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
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

    public function __construct(?Context $context, #[SensitiveParameter] private readonly string $url)
    {
        parent::__construct($context, new SiteVariables(Site::current()));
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
