<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\ListPaymentsRequest;
use App\Queries\PaymentList;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Pkp\Core\Actions\Payments\FulfillPayment;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Http\Resources\OpenPaymentResource;
use Pkp\Core\Http\Resources\PaymentResource;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Payments\ManualPayment;
use Pkp\Core\Payments\PaymentMethods;
use Pkp\Core\Support\Csv;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** What readers have bought, or want to buy. */
final class PaymentController
{
    /** What was received. With `Accept: text/csv` all of it as a table. */
    public function index(ListPaymentsRequest $request, Press $press): AnonymousResourceCollection|StreamedResponse
    {
        $query = $request->list($press)->completed();

        if (Csv::isWanted($request)) {
            return Csv::download("payments-$press->path", array_map(__(...), [
                'manager.payment.paymentId', 'manager.payment.timestamp', 'manager.payment.paymentType', 'common.id', 'common.name', 'user.username',
                'manager.payment.amount', 'manager.paymentMethod.currency', 'manager.payment.paymentMethod',
            ]), $query->lazy(500)->map(fn (CompletedPayment $payment) => [
                $payment->id, $payment->timestamp, $payment->payment_type->label(), $payment->assoc_id,
                $payment->user?->name(), $payment->user?->username, $payment->amount, $payment->currency_code_alpha, $payment->payment_method_plugin_name,
            ]));
        }

        $payments = $query->paginate($request->perPage());

        return PaymentResource::collection($payments->setCollection(PaymentResource::all($payments->getCollection(), PaymentList::names($payments->items()))));
    }

    public function show(Press $press, CompletedPayment $completedPayment): PaymentResource
    {
        return new PaymentResource($completedPayment->load('user'), PaymentList::names([$completedPayment]));
    }

    /** What somebody wants to buy but has not paid yet. */
    public function open(ListPaymentsRequest $request, Press $press, PaymentMethods $methods): AnonymousResourceCollection
    {
        $payments = $request->list($press)->open()->paginate($request->perPage());
        $names = PaymentList::names($payments->items());
        $method = $methods->of($press);

        return OpenPaymentResource::collection($payments->through(
            fn (OpenPayment $payment) => new OpenPaymentResource($payment, $names, $method),
        ));
    }

    /** The money has arrived, e.g. in the bank account. From now on the reader gets the file. */
    public function confirm(Press $press, OpenPayment $openPayment, FulfillPayment $fulfill, PaymentMethods $methods): PaymentResource
    {
        $manual = array_find($methods->all($press), fn (PaymentMethod $method) => $method->name() === ManualPayment::NAME);
        $payment = $fulfill->handle($openPayment->id, $manual ?? throw new StateConflict('payments_disabled', __('payment.error.notConfigured')));

        return new PaymentResource($payment->load('user'), PaymentList::names([$payment]));
    }

    public function destroy(Press $press, OpenPayment $openPayment): Response
    {
        $openPayment->delete();

        return response()->noContent();
    }
}
