<?php

namespace App\Http\Controllers\Api\Me;

use App\Enums\PaymentType;
use App\Http\Requests\Payments\BuyContentRequest;
use App\Models\Issue;
use App\Payments\Access;
use App\Queries\PaymentList;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Pkp\Core\Actions\Payments\AnnouncePayment;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Enums\PublicationStatus;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Http\Resources\OpenPaymentResource;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Payments\PaymentMethods;

/** What the user wants to pay for. */
final readonly class PaymentController
{
    public function __construct(private PaymentMethods $methods) {}

    public function show(Journal $journal, OpenPayment $openPayment): OpenPaymentResource
    {
        return $this->resource($journal, $openPayment);
    }

    /** Buy an article or an issue that the user cannot read otherwise. */
    public function store(BuyContentRequest $request, Journal $journal, Access $access, RequestPayment $requestPayment): JsonResponse
    {
        $reader = $access->of($request, $journal);

        if ($request->filled('submissionId')) {
            $publication = Submission::query()->where('context_id', $journal->id)
                ->whereRelation('currentPublication', 'status', PublicationStatus::Published)
                ->with(['currentPublication.issue', 'currentPublication.submission'])
                ->findOrFail($request->integer('submissionId'))->currentPublication;
            [$type, $itemId, $price] = [PaymentType::PurchaseArticle, $publication->submission_id, $reader->toArticle($publication)->articlePrice];
        } else {
            $issue = Issue::query()->published()->where('journal_id', $journal->id)->findOrFail($request->integer('issueId'));
            [$type, $itemId, $price] = [PaymentType::PurchaseIssue, $issue->id, $reader->toIssue($issue)->issuePrice];
        }

        if ($price === null) {
            throw new StateConflict('nothing_to_pay', __('payment.error.nothingToPay'));
        }

        $payment = $requestPayment->handle($journal, $request->user(), $type, $itemId, $price, $request->validated('returnUrl'));

        return $this->resource($journal, $payment)->response()->setStatusCode(201);
    }

    /** The user pays now. The answer has an address to go to, or tells what to do. */
    public function begin(Request $request, Journal $journal, OpenPayment $openPayment): JsonResponse
    {
        $step = $this->methods->toPay($openPayment, $journal)->begin($openPayment, $journal, $request->user());

        return response()->json(['data' => ['url' => $step->url, 'instructions' => $step->instructions]]);
    }

    /** The user has paid outside of the application. */
    public function announce(Request $request, Journal $journal, OpenPayment $openPayment, AnnouncePayment $announce): OpenPaymentResource
    {
        return $this->resource($journal, $announce->handle($openPayment, $journal, $request->user()));
    }

    private function resource(Journal $journal, OpenPayment $payment): OpenPaymentResource
    {
        return new OpenPaymentResource($payment->loadMissing('user'), PaymentList::names([$payment]), $this->methods->of($journal));
    }
}
