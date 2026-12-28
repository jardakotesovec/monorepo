<?php

namespace App\Mail\Subscriptions;

use App\Enums\Role;
use App\Mail\MailType;
use App\Mail\Submissions\SubmissionMail;
use App\Mail\Variable;
use App\Mail\Variables\JournalVariables;
use App\Mail\Variables\PaymentVariables;
use App\Mail\Variables\SubmissionVariables;
use App\Models\OpenPayment;
use App\Models\Submission;

/** Asks the author for the publication fee. */
#[MailType(
    key: 'PAYMENT_REQUEST_NOTIFICATION',
    name: 'mailable.paymentRequest.name',
    description: 'mailable.paymentRequest.description',
    to: [Role::Author],
)]
final class PaymentRequested extends SubmissionMail
{
    protected const array SOURCES = [JournalVariables::class, SubmissionVariables::class, PaymentVariables::class];

    public function __construct(Submission $submission, private readonly OpenPayment $payment)
    {
        parent::__construct($submission, new PaymentVariables($payment, $submission->loadMissing('journal')->journal));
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
