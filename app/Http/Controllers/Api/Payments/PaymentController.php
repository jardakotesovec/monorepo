<?php

namespace App\Http\Controllers\Api\Payments;

use App\Actions\Payments\FulfillPayment;
use App\Enums\NotificationType;
use App\Exceptions\StateConflict;
use App\Extensions\Contracts\PaymentMethod;
use App\Http\Requests\Payments\ListPaymentsRequest;
use App\Http\Resources\Payments\OpenPaymentResource;
use App\Http\Resources\Payments\PaymentResource;
use App\Models\CompletedPayment;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Notifications\Notifier;
use App\Payments\ManualPayment;
use App\Payments\PaymentMethods;
use App\Queries\PaymentList;
use App\Support\Csv;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** The payments of a journal, for those who look after its subscriptions. */
final class PaymentController
{
    /** What was received. With `Accept: text/csv` all of it as a table. */
    public function index(ListPaymentsRequest $request, Journal $journal): AnonymousResourceCollection|StreamedResponse
    {
        $query = $request->list($journal)->completed();

        if (Csv::isWanted($request)) {
            return Csv::download("payments-$journal->path", array_map(__(...), [
                'manager.payment.paymentId', 'manager.payment.timestamp', 'manager.payment.paymentType', 'common.id', 'common.name', 'user.username',
                'manager.payment.amount', 'manager.subscriptionTypes.form.currency', 'manager.payment.paymentMethod',
            ]), $query->lazy(500)->map(fn (CompletedPayment $payment) => [
                $payment->id, $payment->timestamp, str($payment->payment_type->name)->headline()->toString(), $payment->assoc_id,
                $payment->user?->name(), $payment->user?->username, $payment->amount, $payment->currency_code_alpha, $payment->payment_method_plugin_name,
            ]));
        }

        $payments = $query->paginate($request->perPage());

        return PaymentResource::collection($payments->setCollection(PaymentResource::all($payments->getCollection())));
    }

    public function show(Request $request, Journal $journal, CompletedPayment $completedPayment): PaymentResource
    {
        // Under the same conditions as in the list.
        return PaymentResource::all(new PaymentList($journal, $request->user())->completed()->whereKey($completedPayment->id)->get())->first() ?? abort(404);
    }

    /** What somebody wants to pay for but has not paid yet. */
    public function open(ListPaymentsRequest $request, Journal $journal, PaymentMethods $methods): AnonymousResourceCollection
    {
        $payments = $request->list($journal)->open()->paginate($request->perPage());
        $names = PaymentList::names($payments->items());
        $method = $methods->of($journal);

        return OpenPaymentResource::collection($payments->through(
            fn (OpenPayment $payment) => new OpenPaymentResource($payment, $names, $method),
        ));
    }

    /** The money has arrived, e.g. in the bank account. */
    public function confirm(Journal $journal, OpenPayment $openPayment, FulfillPayment $fulfill, PaymentMethods $methods): PaymentResource
    {
        $manual = array_find($methods->all($journal), fn (PaymentMethod $method) => $method->name() === ManualPayment::NAME);
        $payment = $fulfill->handle($openPayment->id, $manual ?? throw new StateConflict('payments_disabled', __('payment.error.notConfigured')));

        return PaymentResource::all(collect([$payment->load('user')]))->first();
    }

    public function destroy(Journal $journal, OpenPayment $openPayment, Notifier $notifier): Response
    {
        $notifier->clear($openPayment, NotificationType::PaymentRequired);
        $openPayment->delete();

        return response()->noContent();
    }
}
