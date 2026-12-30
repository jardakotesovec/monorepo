<?php

namespace Pkp\Core\Mail\Accounts;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\SiteVariables;
use Pkp\Core\Models\Site;
use SensitiveParameter;

/** Activates a new account that was made on the site. */
#[MailType(
    key: 'USER_VALIDATE_SITE',
    name: 'mailable.validateEmailSite.name',
    description: 'mailable.validateEmailSite.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class ConfirmEmailForSite extends TemplateMail
{
    protected const array SOURCES = [SiteVariables::class];

    public function __construct(#[SensitiveParameter] private readonly string $url)
    {
        parent::__construct(null, new SiteVariables(Site::current()));
    }

    #[Variable('emailTemplate.variable.activateUrl', secret: true)]
    public function activateUrl(): string
    {
        return $this->url;
    }
}
