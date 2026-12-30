<?php

namespace Pkp\Core\Listeners;

use Illuminate\Mail\Events\MessageSending;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Models\Site;
use Symfony\Component\Mime\Address;

/**
 * Who an email comes from, as far as mail servers are concerned.
 *
 * A server may only send for its own domain; others refuse an email that says it
 * is from an editor's university (DMARC). It then has to come from an address
 * of this server, and answers go to the editor.
 */
final class ApplySenderRules
{
    public function handle(MessageSending $event): void
    {
        $rules = config('pkp.mail');
        $ofContext = $rules['context_envelope_sender'] ? TemplateMail::behind($event)?->envelopeSender : null;
        $address = $ofContext ?: $rules['envelope_sender'];

        if (blank($address)) {
            return;
        }

        $message = $event->message->sender($address);

        if ($rules['from_envelope_sender'] && $rules['envelope_sender']) {
            $from = $message->getFrom();
            $answersTo = array_map(fn (Address $address) => strtolower($address->getAddress()), $message->getReplyTo());

            $message->addReplyTo(...array_filter($from, fn (Address $address) => ! in_array(strtolower($address->getAddress()), $answersTo, true)));
            $message->from(new Address($rules['envelope_sender'], strtr($rules['from_name'], [
                '%n' => implode(', ', array_map(fn (Address $address) => $address->getName(), $from)),
                '%s' => (string) Site::current()->title,
            ])));
        }
    }
}
