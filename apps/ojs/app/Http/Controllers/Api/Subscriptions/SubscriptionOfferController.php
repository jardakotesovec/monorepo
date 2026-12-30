<?php

namespace App\Http\Controllers\Api\Subscriptions;

use App\Enums\PaymentType;
use App\Http\Resources\Subscriptions\SubscriptionTypeResource;
use App\Payments\Fees;
use Illuminate\Http\JsonResponse;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Payments\PaymentMethods;

/** What everybody can read about subscribing to the journal. */
final class SubscriptionOfferController
{
    public function __invoke(Journal $journal, PaymentMethods $methods, Fees $fees): JsonResponse
    {
        abort_unless($journal->publishing_mode === PublishingMode::Subscription, 404);

        return response()->json(['data' => [
            'contact' => [
                'name' => $journal->subscription_name,
                'email' => $journal->subscription_email,
                'phone' => $journal->subscription_phone,
                'mailingAddress' => $journal->subscription_mailing_address,
            ],
            'additionalInformation' => $journal->subscription_additional_information->all(),
            'types' => SubscriptionTypeResource::collection($journal->subscriptionTypes()->getQuery()->publiclyOffered()->orderBy('type_id')->get()),
            'articlePrice' => $fees->of($journal, PaymentType::PurchaseArticle)?->toArray(),
            'issuePrice' => $fees->of($journal, PaymentType::PurchaseIssue)?->toArray(),
            // Otherwise people have to write to the contact.
            'canBuyOnline' => $methods->of($journal) !== null,
        ]]);
    }
}
