<?php

namespace App\Actions\Payments;

use App\Enums\NotificationType;
use App\Enums\PaymentType;
use App\Exceptions\StateConflict;
use App\Mail\Subscriptions\PaymentRequested;
use App\Models\OpenPayment;
use App\Models\Submission;
use App\Notifications\Notifier;
use App\Payments\Fees;
use App\Payments\PaymentData;
use App\Submissions\AssignedAuthors;
use Illuminate\Support\Facades\DB;

/**
 * Asks the authors for the publication fee, also a second time. The first of
 * them is named as the payer, but any of them can pay.
 */
final readonly class RequestPublicationFee
{
    public function __construct(private Fees $fees, private ClosePaymentRequests $closeRequests, private Notifier $notifier) {}

    public function handle(Submission $submission): void
    {
        $fee = $this->fees->dueFor($submission) ?? throw new StateConflict('no_fee_due', __('payment.error.nothingToPay'));
        $authors = AssignedAuthors::of($submission);

        if ($authors->isEmpty()) {
            return;
        }

        DB::transaction(function () use ($submission, $fee, $authors) {
            $this->closeRequests->handle(PaymentType::Publication, $submission->id);
            $payment = OpenPayment::create(['payment_data' => new PaymentData(
                type: PaymentType::Publication,
                journalId: $submission->context_id,
                amount: $fee->amount,
                currency: $fee->currency,
                userId: $authors->first()->id,
                itemId: $submission->id,
            )]);

            $this->notifier->send(NotificationType::PaymentRequired, $submission->journal, $authors, $payment,
                mail: fn () => new PaymentRequested($submission, $payment));
        });
    }
}
