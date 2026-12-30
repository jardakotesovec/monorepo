<?php

namespace Pkp\Core\Mail\Accounts;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Context;
use SensitiveParameter;

/** Activates a new account that was made in a context. */
#[MailType(
    key: 'USER_VALIDATE_CONTEXT',
    name: 'mailable.validateEmailContext.name',
    description: 'mailable.validateEmailContext.description',
    to: [Role::SectionEditor, Role::Assistant, Role::Author, Role::Reader, Role::Reviewer, Role::SubscriptionManager],
)]
final class ConfirmEmailForContext extends TemplateMail
{
    public function __construct(Context $context, #[SensitiveParameter] private readonly string $url)
    {
        parent::__construct($context);

        // Whoever has trouble with it can answer. Without such a contact it comes from the context, as all others.
        if (filled($context->support_email)) {
            $this->from($context->support_email, $context->support_name);
        }
    }

    #[Variable('emailTemplate.variable.activateUrl', secret: true)]
    public function activateUrl(): string
    {
        return $this->url;
    }
}
