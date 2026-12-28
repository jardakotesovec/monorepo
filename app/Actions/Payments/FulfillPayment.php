<?php

namespace App\Actions\Payments;

use App\Actions\Subscriptions\ExtendSubscription;
use App\Enums\PaymentType;
use App\Events\PaymentReceived;
use App\Exceptions\StateConflict;
use App\Extensions\Contracts\PaymentMethod;
use App\Models\CompletedPayment;
use App\Models\OpenPayment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;

/**
 * The money has arrived: give the user what they paid for.
 *
 * A provider that calls twice, even at the same time, gets the same answer
 * twice, and it has its effect once.
 */
final readonly class FulfillPayment
{
    public function __construct(private ExtendSubscription $extendSubscription, private ClosePaymentRequests $closeRequests) {}

    /** @param int $id of the queued payment */
    public function handle(int $id, PaymentMethod $method): CompletedPayment
    {
        return DB::transaction(function () use ($id, $method) {
            // Neither can they buy another subscription in place of this one at the same time, see BuySubscription.
            $payerId = OpenPayment::query()->whereKey($id)->value('user_id');
            User::lockRow($payerId);
            $payment = OpenPayment::query()->lockForUpdate()->find($id);

            if ($payment === null) {
                return CompletedPayment::query()->firstWhere('queued_payment_id', $id)
                    ?? throw new ModelNotFoundException()->setModel(OpenPayment::class, [$id]);
            }

            $subscription = in_array($payment->payment_type, [PaymentType::PurchaseSubscription, PaymentType::RenewSubscription], true)
                ? Subscription::query()->where('journal_id', $payment->context_id)->find($payment->assoc_id)
                    ?? throw new StateConflict('subscription_deleted', __('payment.notFound'))
                : null;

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

            if ($subscription) {
                $this->extendSubscription->handle($subscription);
            }

            // Several authors can have been asked for the same publication fee.
            $this->closeRequests->handle($payment->payment_type, $payment->assoc_id, $payment->payment_type === PaymentType::Publication ? null : $payment->user_id);
            $payment->delete();
            PaymentReceived::dispatch($completed);

            return $completed;
        });
    }
}
