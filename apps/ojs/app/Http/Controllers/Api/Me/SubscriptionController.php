<?php

namespace App\Http\Controllers\Api\Me;

use App\Actions\Subscriptions\BuySubscription;
use App\Actions\Subscriptions\PaySubscription;
use App\Http\Requests\Payments\ReturnUrlRequest;
use App\Http\Requests\Subscriptions\BuySubscriptionRequest;
use App\Http\Resources\Subscriptions\OwnSubscriptionResource;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentMethods;

/** The user's own subscriptions, and those of institutions that they look after. */
final readonly class SubscriptionController
{
    public function __construct(private PaymentMethods $methods) {}

    public function index(Request $request, Journal $journal): AnonymousResourceCollection
    {
        $canPay = $this->methods->of($journal) !== null;

        return OwnSubscriptionResource::collection($this->of($request->user(), $journal)->orderByDesc('subscription_id')->get()
            ->map(fn (Subscription $subscription) => new OwnSubscriptionResource($subscription, $canPay)));
    }

    /** Subscribe. The answer says what to pay; `openPaymentId` is null if it costs nothing. */
    public function store(BuySubscriptionRequest $request, Journal $journal, BuySubscription $buy): JsonResponse
    {
        $payment = $buy->handle($journal, $request->user(), $request->type(), $request->validated('membership'), $request->institution(), $request->validated('returnUrl'));

        return $this->payment($payment);
    }

    /** Pay for another period, or for a subscription that was not paid yet. */
    public function pay(ReturnUrlRequest $request, Journal $journal, Subscription $subscription, PaySubscription $pay): JsonResponse
    {
        $subscription = $this->of($request->user(), $journal)->findOrFail($subscription->id);

        return $this->payment($pay->handle($journal, $request->user(), $subscription, $request->validated('returnUrl')));
    }

    private function payment(?OpenPayment $payment): JsonResponse
    {
        return response()->json(['data' => ['openPaymentId' => $payment?->id]], 201);
    }

    /** @return Builder<Subscription> */
    private function of(User $user, Journal $journal): Builder
    {
        return Subscription::query()->where('journal_id', $journal->id)->where('user_id', $user->id)
            ->with(['type', 'institutionalSubscription.institution.ipRanges']);
    }
}
