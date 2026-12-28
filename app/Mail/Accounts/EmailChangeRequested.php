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
        ?Journal $journal,
        private readonly string $newAddress,
        #[SensitiveParameter] private readonly string $acceptUrl,
        #[SensitiveParameter] private readonly string $declineUrl,
    ) {
        parent::__construct($journal, new SiteVariables(Site::current()));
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
