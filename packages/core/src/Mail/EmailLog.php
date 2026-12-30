<?php

namespace Pkp\Core\Mail;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\EmailLogEntry;
use Pkp\Core\Models\Submission;

/** Keeps the emails about a submission, so that its editors can see what was sent. */
final class EmailLog
{
    public static function record(TemplateMail $mail, bool $failed = false): void
    {
        if ($mail->submissionId === null) {
            return;
        }

        // The email has left. An error here would send it once more.
        rescue(fn () => DB::transaction(fn () => EmailLogEntry::create([
            'assoc_type' => new Submission()->getMorphClass(),
            'assoc_id' => $mail->submissionId,
            'sender_id' => $mail->senderId,
            'event_type' => MailType::of($mail::class)->log,
            'from_address' => self::addresses($mail->from),
            'recipients' => self::addresses($mail->to),
            'cc_recipients' => self::addresses($mail->cc),
            'bcc_recipients' => self::addresses($mail->bcc),
            'subject' => mb_substr($mail->subject, 0, 255),
            'body' => mb_strcut($mail->loggedBody, 0, 65535),
            'date_failed' => $failed ? now() : null,
        ])->recipientUsers()->attach($mail->recipientIds)));
    }

    /** @param list<array{address: string, name: string|null}> $addresses */
    private static function addresses(array $addresses): string
    {
        return collect($addresses)
            ->map(fn (array $address) => filled($address['name']) ? "\"{$address['name']}\" <{$address['address']}>" : $address['address'])
            ->implode(', ');
    }
}
