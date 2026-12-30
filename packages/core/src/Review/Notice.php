<?php

namespace Pkp\Core\Review;

use Illuminate\Support\Facades\Mail;
use Pkp\Core\Mail\Reviews\ReviewMail;
use Pkp\Core\Models\User;

/**
 * An editor tells the reviewer about something, with a text of their own or
 * with the template. An action gets null instead if nobody is to be told.
 */
final readonly class Notice
{
    public function __construct(private ?User $sender, private ?string $subject = null, private ?string $body = null) {}

    public function send(ReviewMail $mail, User $reviewer): void
    {
        $mail->sentBy($this->sender);

        if ($this->subject !== null && $this->body !== null) {
            $mail->written($this->subject, $this->body);
        }

        Mail::to($reviewer)->send($mail);
    }
}
