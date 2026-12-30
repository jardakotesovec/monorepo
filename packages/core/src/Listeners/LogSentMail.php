<?php

namespace Pkp\Core\Listeners;

use Illuminate\Mail\Events\MessageSent;
use Pkp\Core\Mail\EmailLog;
use Pkp\Core\Mail\TemplateMail;

final class LogSentMail
{
    public function handle(MessageSent $event): void
    {
        if ($mail = TemplateMail::behind($event)) {
            EmailLog::record($mail);
        }
    }
}
