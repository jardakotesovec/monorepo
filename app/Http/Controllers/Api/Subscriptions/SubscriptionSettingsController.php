<?php

namespace App\Http\Controllers\Api\Subscriptions;

use App\Actions\Journals\UpdateJournal;
use App\Enums\JournalSettingsGroup;
use App\Extensions\Contracts\PaymentMethod;
use App\Http\Requests\Subscriptions\SaveFeesRequest;
use App\Http\Requests\Subscriptions\SaveSubscriptionPoliciesRequest;
use App\Http\Resources\JournalSettingsResource;
use App\Models\Journal;
use App\Payments\PaymentMethods;
use App\Payments\Price;
use Illuminate\Http\JsonResponse;

/** The settings that belong to the work of the subscription managers. The others are for the managers of the journal. */
final readonly class SubscriptionSettingsController
{
    public function policies(Journal $journal): JournalSettingsResource
    {
        return new JournalSettingsResource($journal, JournalSettingsGroup::Subscriptions);
    }

    public function updatePolicies(SaveSubscriptionPoliciesRequest $request, Journal $journal, UpdateJournal $update): JournalSettingsResource
    {
        $update->handle($journal, $request->changes());

        return $this->policies($journal);
    }

    public function fees(Journal $journal, PaymentMethods $methods): JsonResponse
    {
        return response()->json(['data' => [
            'publicationFee' => new Price((float) $journal->publication_fee, $journal->currency)->amount,
            'purchaseArticleFee' => new Price((float) $journal->purchase_article_fee, $journal->currency)->amount,
            'purchaseIssueFee' => new Price((float) $journal->purchase_issue_fee, $journal->currency)->amount,
            'currency' => $journal->currency,
            'restrictOnlyPdf' => $journal->restrict_only_pdf,
            // Fees have no effect until somebody can pay them.
            'isPaymentPossible' => $methods->of($journal) !== null,
            'paymentMethods' => array_map(fn (PaymentMethod $method) => [
                'name' => $method->name(),
                'title' => $method->title(),
                'isOnline' => $method->isOnline(),
                'isConfigured' => $method->isConfigured($journal),
                'isChosen' => $method->name() === $journal->payment_plugin_name,
            ], $methods->all($journal)),
        ]]);
    }

    public function updateFees(SaveFeesRequest $request, Journal $journal, UpdateJournal $update, PaymentMethods $methods): JsonResponse
    {
        $update->handle($journal, $request->changes());

        return $this->fees($journal, $methods);
    }
}
