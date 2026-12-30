<?php

namespace App\Actions\Payments;

use App\Enums\PaymentType;
use App\Mail\Subscriptions\PaymentRequested;
use App\Payments\Fees;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Payments\ClosePaymentRequests;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Payments\PaymentData;
use Pkp\Core\Submissions\AssignedAuthors;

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
                contextId: $submission->context_id,
                amount: $fee->amount,
                currency: $fee->currency,
                userId: $authors->first()->id,
                itemId: $submission->id,
            )]);

            $this->notifier->send(NotificationType::PaymentRequired, $submission->context, $authors, $payment,
                mail: fn () => new PaymentRequested($submission, $payment));
        });
    }
}
