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

/** For the new address. The present one gets EmailChangeNotice. */
#[MailType(
    key: 'CHANGE_EMAIL',
    name: 'mailable.changeProfileEmailInvitationNotify.name',
    description: 'mailable.changeProfileEmailInvitationNotify.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class EmailChangeRequested extends TemplateMail
{
    protected const array SOURCES = [SiteVariables::class];

    public function __construct(
        ?Context $context,
        private readonly string $newAddress,
        #[SensitiveParameter] private readonly string $acceptUrl,
        #[SensitiveParameter] private readonly string $declineUrl,
    ) {
        parent::__construct($context, new SiteVariables(Site::current()));
    }

    #[Variable('user.email')]
    public function newEmail(): string
    {
        return $this->newAddress;
    }

    #[Variable('emailTemplate.variable.invitation.acceptUrl', secret: true)]
    public function acceptInvitationUrl(): string
    {
        return $this->acceptUrl;
    }

    #[Variable('emailTemplate.variable.invitation.declineUrl', secret: true)]
    public function declineInvitationUrl(): string
    {
        return $this->declineUrl;
    }
}
