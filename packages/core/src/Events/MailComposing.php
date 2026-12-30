<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Pkp\Core\Mail\Placeholders;
use Pkp\Core\Mail\TemplateMail;

/**
 * An email is about to be written. A plugin can change values of placeholders
 * or add its own: $event->values->set('conferenceName', '…'). To stop an email
 * or change the finished one, listen to Laravel's MessageSending.
 */
final readonly class MailComposing
{
    use Dispatchable;

    public function __construct(public TemplateMail $mail, public Placeholders $values) {}
}
