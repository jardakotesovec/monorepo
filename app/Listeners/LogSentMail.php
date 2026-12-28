<?php

namespace App\Listeners;

use App\Mail\EmailLog;
use App\Mail\TemplateMail;
use Illuminate\Mail\Events\MessageSent;

final class LogSentMail
{
    public function handle(MessageSent $event): void
    {
        if ($mail = TemplateMail::behind($event)) {
            EmailLog::record($mail);
        }
    }
}
