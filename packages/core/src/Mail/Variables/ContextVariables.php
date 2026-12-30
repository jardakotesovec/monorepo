<?php

namespace Pkp\Core\Mail\Variables;

use Illuminate\Support\HtmlString;
use Pkp\Core\Mail\Placeholders;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\Html;

final class ContextVariables extends Variables
{
    public function __construct(private readonly Context $subject)
    {
        parent::__construct($subject);
    }

    #[Variable('emailTemplate.variable.context.contextName')]
    public function contextName(): string
    {
        return (string) $this->subject->name;
    }

    #[Variable('emailTemplate.variable.context.contextAcronym')]
    public function contextAcronym(): string
    {
        return (string) $this->subject->acronym;
    }

    /** The signature has placeholders of its own. */
    #[Variable('emailTemplate.variable.context.contextSignature')]
    public function contextSignature(): HtmlString
    {
        $values = new Placeholders(Variable::valuesOf($this))->without(['contextSignature']);

        return new HtmlString($values->fill(Html::clean($this->subject->email_signature)));
    }

    #[Variable('emailTemplate.variable.context.contextUrl')]
    public function contextUrl(): string
    {
        return $this->page();
    }

    #[Variable('emailTemplate.variable.context.contactName')]
    public function contactName(): string
    {
        return (string) $this->subject->contact_name;
    }

    #[Variable('emailTemplate.variable.context.contactEmail')]
    public function contactEmail(): string
    {
        return (string) $this->subject->contact_email;
    }

    #[Variable('emailTemplate.variable.context.mailingAddress')]
    public function mailingAddress(): HtmlString
    {
        return new HtmlString(nl2br(Html::clean($this->subject->mailing_address)));
    }

    #[Variable('emailTemplate.variable.context.passwordLostUrl')]
    public function passwordLostUrl(): string
    {
        return $this->page('login/lostPassword');
    }

    #[Variable('emailTemplate.variable.context.submissionsUrl')]
    public function submissionsUrl(): string
    {
        return $this->page('dashboard');
    }

    #[Variable('emailTemplate.variable.context.userProfileUrl')]
    public function userProfileUrl(): string
    {
        return $this->page('user/profile');
    }
}
