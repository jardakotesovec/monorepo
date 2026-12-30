<?php

namespace App\Mail\Subscriptions;

use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\MailType;
use Pkp\Core\Mail\Submissions\SubmissionMail;
use Pkp\Core\Mail\Variable;
use Pkp\Core\Mail\Variables\ContextVariables;
use Pkp\Core\Mail\Variables\PaymentVariables;
use Pkp\Core\Mail\Variables\SubmissionVariables;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Submission;

/** Asks the author for the publication fee. */
#[MailType(
    key: 'PAYMENT_REQUEST_NOTIFICATION',
    name: 'mailable.paymentRequest.name',
    description: 'mailable.paymentRequest.description',
    to: [Role::Author],
)]
final class PaymentRequested extends SubmissionMail
{
    protected const array SOURCES = [ContextVariables::class, SubmissionVariables::class, PaymentVariables::class];

    public function __construct(Submission $submission, private readonly OpenPayment $payment)
    {
        parent::__construct($submission, new PaymentVariables($payment, $submission->loadMissing('context')->context));
    }

    #[Variable('emailTemplate.variable.queuedPaymentUrl')]
    public function queuedPaymentUrl(): string
    {
        return $this->page("payment/pay/{$this->payment->id}");
    }

    #[Variable('emailTemplate.variable.submissionGuidelinesUrl')]
    public function submissionGuidelinesUrl(): string
    {
        return $this->page('about/submissions');
    }

    protected function footer(): string
    {
        return __('emails.paymentRequestNotification.footer');
    }
}
