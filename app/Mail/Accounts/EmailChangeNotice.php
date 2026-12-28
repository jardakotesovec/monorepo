<?php

namespace App\Mail\Accounts;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Mail\Variables\SiteVariables;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use SensitiveParameter;

/**
 * Tells the present address that the account shall get another one, and how to
 * stop that. It protects the account, so journals cannot change the text.
 */
#[MailType(to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager])]
final class EmailChangeNotice extends TemplateMail
{
    protected const array SOURCES = [SiteVariables::class];

    public function __construct(
        ?Journal $journal,
        User $user,
        private readonly string $newAddress,
        #[SensitiveParameter] private readonly string $declineUrl,
    ) {
        parent::__construct($journal, new SiteVariables(Site::current()));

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
