<?php

namespace App\Http\Controllers\Api\Payments;

use App\Actions\Payments\RecordPublicationFee;
use App\Actions\Payments\RequestPublicationFee;
use App\Enums\PaymentType;
use App\Enums\PublicationFeeStatus;
use App\Http\Requests\Payments\RecordPublicationFeeRequest;
use App\Payments\Access;
use App\Payments\Fees;
use Illuminate\Http\JsonResponse;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Submission;

/** What the authors pay for the publication of their article. */
final readonly class PublicationFeeController
{
    public function __construct(private Fees $fees, private Access $access) {}

    public function show(Journal $journal, Submission $submission): JsonResponse
    {
        $payment = $submission->completedPayments()->where('payment_type', PaymentType::Publication)->orderByDesc('completed_payment_id')->first();
        $requested = OpenPayment::query()->where('payment_type', PaymentType::Publication)->where('assoc_id', $submission->id)->latest('queued_payment_id')->first();
        $fee = $this->fees->of($journal, PaymentType::Publication);

        return response()->json(['data' => [
            // Null if the journal asks for none at present.
            'fee' => $fee?->toArray(),
            'status' => PublicationFeeStatus::of($payment)->value,
            'isDue' => $this->access->isFeeDue($submission),
            'paidAt' => $payment?->timestamp->toIso8601String(),
            'requestedAt' => $requested?->date_created->toIso8601String(),
            'announcedAt' => $requested?->date_announced?->toIso8601String(),
            /** @var list<string> */
            'statuses' => $fee === null ? [] : array_column(PublicationFeeStatus::cases(), 'value'),
        ]]);
    }

    public function update(RecordPublicationFeeRequest $request, Journal $journal, Submission $submission, RecordPublicationFee $record): JsonResponse
    {
        $record->handle($submission, $request->enum('status', PublicationFeeStatus::class), $request->user());

        return $this->show($journal, $submission);
    }

    /** Ask the authors for it, also a second time. */
    public function request(Journal $journal, Submission $submission, RequestPublicationFee $requestFee): JsonResponse
    {
        $requestFee->handle($submission);

        return $this->show($journal, $submission);
    }
}
