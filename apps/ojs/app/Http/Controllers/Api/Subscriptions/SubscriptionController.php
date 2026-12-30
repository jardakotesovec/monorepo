<?php

namespace App\Http\Controllers\Api\Subscriptions;

use App\Actions\Subscriptions\ExtendSubscription;
use App\Actions\Subscriptions\SaveSubscription;
use App\Enums\PaymentType;
use App\Http\Requests\Subscriptions\ListSubscriptionsRequest;
use App\Http\Requests\Subscriptions\SaveSubscriptionRequest;
use App\Http\Resources\Subscriptions\SubscriptionResource;
use App\Models\Subscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Payments\ClosePaymentRequests;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Institution;
use Pkp\Core\Support\Csv;
use Pkp\Core\Support\Html;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The subscriptions of people and institutions, for the subscription managers. */
final class SubscriptionController
{
    /** Of readers and institutions. With `Accept: text/csv` all of them as a table. */
    public function index(ListSubscriptionsRequest $request, Journal $journal): AnonymousResourceCollection|StreamedResponse
    {
        $query = $request->list($journal)->query();

        return Csv::isWanted($request)
            ? Csv::download("subscriptions-{$journal->path}", array_map(__(...), [
                'common.id', 'manager.subscriptions.form.typeId', 'manager.subscriptions.form.status', 'common.name', 'user.username', 'user.email',
                'manager.subscriptions.form.institutionName', 'manager.subscriptions.form.domain', 'manager.subscriptions.form.dateStart',
                'manager.subscriptions.form.dateEnd', 'manager.subscriptions.form.membership', 'manager.subscriptions.form.referenceNumber',
                'manager.subscriptions.form.notes',
            ]), $query->lazy(500)->map($this->row(...)))
            : SubscriptionResource::collection($query->paginate($request->perPage()));
    }

    public function store(SaveSubscriptionRequest $request, Journal $journal, SaveSubscription $save): JsonResponse
    {
        $subscription = new Subscription(['journal_id' => $journal->id]);

        return new SubscriptionResource($save->handle($subscription, $request->changes(), $request->boolean('notify')))->response()->setStatusCode(201);
    }

    public function show(Journal $journal, Subscription $subscription): SubscriptionResource
    {
        return new SubscriptionResource($subscription->load(['type', 'user', 'institutionalSubscription.institution.ipRanges']));
    }

    public function update(SaveSubscriptionRequest $request, Journal $journal, Subscription $subscription, SaveSubscription $save): SubscriptionResource
    {
        return new SubscriptionResource($save->handle($subscription, $request->changes(), $request->boolean('notify')));
    }

    public function destroy(Journal $journal, Subscription $subscription, ClosePaymentRequests $closeRequests): Response
    {
        DB::transaction(function () use ($subscription, $closeRequests) {
            $closeRequests->handle(PaymentType::forItem(Subscription::class), $subscription->id);
            $subscription->delete();
        });

        return response()->noContent();
    }

    /** Another period, without a payment. */
    public function renew(Journal $journal, Subscription $subscription, ExtendSubscription $extend): SubscriptionResource
    {
        DB::transaction(function () use ($subscription, $extend) {
            $subscription = Subscription::query()->with('type')->lockForUpdate()->findOrFail($subscription->id);

            if ($subscription->type->neverExpires()) {
                throw new StateConflict('never_expires', __('payment.error.notRenewable'));
            }

            $extend->handle($subscription);
        });

        return $this->show($journal, $subscription->refresh());
    }

    /** @return list<string|int|null> */
    private function row(Subscription $subscription): array
    {
        $institutional = $subscription->institutionalSubscription;
        $institution = $institutional?->institution;

        return [
            $subscription->id,
            (string) $subscription->type->name,
            str($subscription->status->name)->headline()->toString(),
            $subscription->user?->name(),
            $subscription->user?->username,
            $subscription->user?->email,
            $institution instanceof Institution ? (string) $institution->name : null,
            $institutional?->domain,
            $subscription->date_start?->toDateString(),
            $subscription->date_end?->toDateString(),
            $subscription->membership,
            $subscription->reference_number,
            Html::text($subscription->notes),
        ];
    }
}
