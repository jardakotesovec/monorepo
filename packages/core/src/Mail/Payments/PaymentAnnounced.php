<?php

namespace Pkp\Core\Mail\Payments;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\TemplateMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Mail\Variables\PaymentVariables;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;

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
    protected const array SOURCES = [ContextVariables::class, PaymentVariables::class];

    public function __construct(Context $context, OpenPayment $payment, private readonly User $payer)
    {
        parent::__construct($context, new PaymentVariables($payment, $context));
        $this->sentBy($payer);
    }

    #[Variable('emailTemplate.variable.manualPayment.senderUsername')]
    public function senderUsername(): string
    {
        return $this->payer->username;
    }
}
