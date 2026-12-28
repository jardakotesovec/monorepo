<?php

namespace App\Http\Controllers\Api\Subscriptions;

use App\Actions\Payments\ClosePaymentRequests;
use App\Actions\SaveOrder;
use App\Http\Requests\OrderRequest;
use App\Http\Requests\Subscriptions\SaveSubscriptionTypeRequest;
use App\Http\Resources\Subscriptions\SubscriptionTypeResource;
use App\Models\Journal;
use App\Models\SubscriptionType;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/** What can be subscribed to, for how long and at which price. */
final class SubscriptionTypeController
{
    /** What readers and institutions can subscribe to, in the order of the journal. */
    public function index(Journal $journal): AnonymousResourceCollection
    {
        return SubscriptionTypeResource::collection($journal->subscriptionTypes()->withCount('subscriptions')->orderBy('type_id')->get());
    }

    public function store(SaveSubscriptionTypeRequest $request, Journal $journal): JsonResponse
    {
        $last = $journal->subscriptionTypes()->max('seq');

        return new SubscriptionTypeResource($journal->subscriptionTypes()->create([...$request->changes(), 'seq' => $last + 1]))->response()->setStatusCode(201);
    }

    public function show(Journal $journal, SubscriptionType $subscriptionType): SubscriptionTypeResource
    {
        return new SubscriptionTypeResource($subscriptionType->loadCount('subscriptions'));
    }

    public function update(SaveSubscriptionTypeRequest $request, Journal $journal, SubscriptionType $subscriptionType): SubscriptionTypeResource
    {
        $subscriptionType->patch($request->changes())->save();

        return new SubscriptionTypeResource($subscriptionType);
    }

    /** Its subscriptions are deleted, too. `subscriptionCount` says how many there are. */
    public function destroy(Journal $journal, SubscriptionType $subscriptionType, ClosePaymentRequests $closeRequests): Response
    {
        DB::transaction(function () use ($subscriptionType, $closeRequests) {
            $closeRequests->ofSubscriptions($subscriptionType->subscriptions()->toBase()->select('subscription_id'));
            $subscriptionType->delete();
        });

        return response()->noContent();
    }

    /** Those that are not named come after the others. */
    public function order(OrderRequest $request, Journal $journal, SaveOrder $save): Response
    {
        $save->handle($journal->subscriptionTypes()->orderBy('type_id'), $request->ids());

        return response()->noContent();
    }
}
