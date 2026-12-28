<?php

namespace App\Mail\Subscriptions;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\TemplateMail;
use App\Mail\Variable;
use App\Mail\Variables\JournalVariables;
use App\Mail\Variables\PaymentVariables;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\User;

/** Somebody says that they have paid outside of the application. */
#[MailType(
    key: 'MANUAL_PAYMENT_NOTIFICATION',
    name: 'mailable.manualPaymentNotify.name',
    description: 'mailable.manualPaymentNotify.description',
    from: [Role::Reader],
    to: [Role::Manager],
)]
final class PaymentAnnounced extends TemplateMail
{
    protected const array SOURCES = [JournalVariables::class, PaymentVariables::class];

    public function __construct(Journal $journal, OpenPayment $payment, private readonly User $payer)
    {
        parent::__construct($journal, new PaymentVariables($payment, $journal));
        $this->sentBy($payer);
    }

    #[Variable('emailTemplate.variable.manualPayment.senderUsername')]
    public function senderUsername(): string
    {
        return $this->payer->username;
    }
}
