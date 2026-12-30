<?php

namespace Pkp\Core\Mail\Variables;

use Illuminate\Support\HtmlString;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Support\Html;

/** The user who writes, or the contact person if the system does. */
final class SenderVariables extends Variables
{
    public function __construct(private readonly ?User $sender, private readonly ?Context $from)
    {
        parent::__construct($from);
    }

    #[Variable('emailTemplate.variable.sender.senderName')]
    public function senderName(): string
    {
        return $this->sender?->name() ?: ($this->from ? (string) $this->from->contact_name : (string) Site::current()->contact_name);
    }

    #[Variable('emailTemplate.variable.sender.senderEmail')]
    public function senderEmail(): string
    {
        return $this->sender->email ?? ($this->from ? (string) $this->from->contact_email : (string) Site::current()->contact_email);
    }

    #[Variable('emailTemplate.variable.sender.signature')]
    public function signature(): HtmlString
    {
        $signature = Html::clean($this->sender?->signature->best());

        return new HtmlString($signature !== '' ? $signature : '<p>'.e($this->senderName()).'</p>');
    }
}
