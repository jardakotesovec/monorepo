<?php

namespace App\Actions\Payments;

use App\Enums\PaymentType;
use App\Enums\PublicationFeeStatus;
use App\Payments\Fees;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Concerns\LocksSubmission;
use Pkp\Core\Actions\Payments\ClosePaymentRequests;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\ManualPayment;
use Pkp\Core\Payments\Price;
use Pkp\Core\Submissions\AssignedAuthors;

/** An editor says that the publication fee was paid, does not have to be paid, or is open again. */
final readonly class RecordPublicationFee
{
    use LocksSubmission;

    public function __construct(private Fees $fees, private ClosePaymentRequests $closeRequests) {}

    public function handle(Submission $submission, PublicationFeeStatus $status, User $actor): void
    {
        $journal = $submission->loadMissing('context')->context;
        $fee = $this->fees->of($journal, PaymentType::Publication)
            ?? throw new StateConflict('no_publication_fee', __('payment.requestPublicationFee.notEnabled'));

        DB::transaction(function () use ($submission, $status, $fee, $actor) {
            $this->lock($submission);
            $payments = $submission->completedPayments()->where('payment_type', PaymentType::Publication)->get();

            if (PublicationFeeStatus::of($payments->first()) === $status) {
                return;
            }

            // Only what an editor has recorded can be taken back. What came through a provider has really been paid.
            if ($payments->contains(fn (CompletedPayment $payment) => ! $payment->isWaiver() && $payment->payment_method_plugin_name !== ManualPayment::NAME && $payment->queued_payment_id !== null)) {
                throw new StateConflict('paid_online', __('payment.alreadyPaid'));
            }

            $payments->each(fn (CompletedPayment $payment) => $payment->delete());

            if ($status !== PublicationFeeStatus::Unpaid) {
                $status === PublicationFeeStatus::Paid
                    // Who has submitted it.
                    ? $this->record($submission, $fee, AssignedAuthors::of($submission)->first())
                    : $this->record($submission, new Price(0, $fee->currency), $actor);
                $this->closeRequests->handle(PaymentType::Publication, $submission->id);
            }
        });
    }

    private function record(Submission $submission, Price $amount, ?User $user): void
    {
        CompletedPayment::create([
            'timestamp' => now(),
            'context_id' => $submission->context_id,
            'user_id' => $user?->id,
            'payment_type' => PaymentType::Publication,
            'assoc_id' => $submission->id,
            'amount' => $amount->amount,
            'currency_code_alpha' => $amount->currency,
            'payment_method_plugin_name' => ManualPayment::NAME,
        ]);
    }
}
