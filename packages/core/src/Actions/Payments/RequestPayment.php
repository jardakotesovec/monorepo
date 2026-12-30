<?php

namespace Pkp\Core\Actions\Payments;

use Illuminate\Support\Facades\DB;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentData;
use Pkp\Core\Payments\PaymentKind;
use Pkp\Core\Payments\Price;

/** Note that somebody wants to pay for something. Money comes later, see FulfillPayment. */
final class RequestPayment
{
    private const int DAYS = 30;

    /** @param string|null $returnUrl where the user goes on after paying */
    public function handle(Context $context, User $payer, PaymentKind $type, int $itemId, Price $price, ?string $returnUrl = null): OpenPayment
    {
        return DB::transaction(function () use ($context, $payer, $type, $itemId, $price, $returnUrl) {
            User::lockRow($payer->id);

            // A second click is the same request. One that was announced as paid has to stay as it was.
            $payment = OpenPayment::query()->open()
                ->where('context_id', $context->id)
                ->where('user_id', $payer->id)
                ->where('payment_type', $type)
                ->where('assoc_id', $itemId)
                ->latest('queued_payment_id')
                ->first();

            if ($payment && (string) $payment->price() === (string) $price) {
                return $payment;
            }

            return OpenPayment::create([
                'expiry_date' => today()->addDays(self::DAYS),
                'payment_data' => new PaymentData($type, $context->id, $price->amount, $price->currency, $payer->id, $itemId, $returnUrl),
            ]);
        });
    }
}
