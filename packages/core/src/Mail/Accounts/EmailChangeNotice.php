<?php

namespace Pkp\Core\Mail\Accounts;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\SiteVariables;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use SensitiveParameter;

/**
 * Tells the present address that the account shall get another one, and how to
 * stop that. It protects the account, so contexts cannot change the text.
 */
#[MailType(to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager])]
final class EmailChangeNotice extends TemplateMail
{
    protected const array SOURCES = [SiteVariables::class];

    public function __construct(
        ?Context $context,
        User $user,
        private readonly string $newAddress,
        #[SensitiveParameter] private readonly string $declineUrl,
    ) {
        parent::__construct($context, new SiteVariables(Site::current()));

        $locale = $user->preferredLocale() ?? app()->getLocale();
        $this->written(__('emails.changeEmailNotice.subject', locale: $locale), __('emails.changeEmailNotice.body', locale: $locale), $locale);
    }

    #[Variable('user.email')]
    public function newEmail(): string
    {
        return $this->newAddress;
    }

    #[Variable('emailTemplate.variable.invitation.declineUrl', secret: true)]
    public function declineInvitationUrl(): string
    {
        return $this->declineUrl;
    }
}
