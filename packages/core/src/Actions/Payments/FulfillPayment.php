<?php

namespace Pkp\Core\Actions\Payments;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Events\PaymentReceived;
use Pkp\Core\Extensions\Contracts\PaymentMethod;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;

/**
 * The money has arrived. What the user paid for they get from those who listen to PaymentReceived.
 *
 * A provider that calls twice, even at the same time, gets the same answer
 * twice, and it has its effect once.
 */
final readonly class FulfillPayment
{
    public function __construct(private ClosePaymentRequests $closeRequests) {}

    /** @param int $id of the queued payment */
    public function handle(int $id, PaymentMethod $method): CompletedPayment
    {
        return DB::transaction(function () use ($id, $method) {
            // Neither can they buy something else in place of this at the same time.
            User::lockRow(OpenPayment::query()->whereKey($id)->value('user_id'));
            $payment = OpenPayment::query()->lockForUpdate()->find($id);

            if ($payment === null) {
                return CompletedPayment::query()->firstWhere('queued_payment_id', $id)
                    ?? throw new ModelNotFoundException()->setModel(OpenPayment::class, [$id]);
            }

            $completed = CompletedPayment::create([
                'queued_payment_id' => $payment->id,
                'timestamp' => now(),
                'context_id' => $payment->context_id,
                'user_id' => $payment->user_id,
                'payment_type' => $payment->payment_type,
                'assoc_id' => $payment->assoc_id,
                'amount' => $payment->payment_data->amount,
                'currency_code_alpha' => $payment->payment_data->currency,
                'payment_method_plugin_name' => $method->name(),
            ]);

            $this->closeRequests->handle($payment->payment_type, $payment->assoc_id, $payment->user_id);
            $payment->delete();
            PaymentReceived::dispatch($completed);

            return $completed;
        });
    }
}
