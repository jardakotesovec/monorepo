<?php

namespace Pkp\Core\Testing;

use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/** The emails as they would arrive: the test configuration keeps them in memory. */
trait ReadsSentMail
{
    /** @return Collection<int, Email> */
    protected function sentMail(?string $to = null): Collection
    {
        $transport = Mail::mailer('array')->getSymfonyTransport();
        $this->assertInstanceOf(ArrayTransport::class, $transport);

        return $transport->messages()
            ->map(fn (SentMessage $message) => $message->getOriginalMessage())
            ->whereInstanceOf(Email::class)
            ->filter(fn (Email $email) => $to === null || in_array($to, array_map(fn (Address $address) => $address->getAddress(), $email->getTo()), true))
            ->values();
    }

    /** @return list<string> */
    protected function attachmentsOf(Email $email): array
    {
        return array_map(fn ($part) => $part->getFilename(), $email->getAttachments());
    }
}
