<?php

namespace App\Mail\Accounts;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Mail\Variables\SiteVariables;
use App\Models\Site;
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
