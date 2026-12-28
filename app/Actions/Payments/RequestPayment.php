<?php

namespace App\Actions\Payments;

use App\Enums\PaymentType;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\User;
use App\Payments\PaymentData;
use App\Payments\Price;
use Illuminate\Support\Facades\DB;

/** Note that somebody wants to pay for something. Money comes later, see FulfillPayment. */
final class RequestPayment
{
    private const int DAYS = 30;

    /** @param string|null $returnUrl where the user goes on after paying */
    public function handle(Journal $journal, User $payer, PaymentType $type, int $itemId, Price $price, ?string $returnUrl = null): OpenPayment
    {
        return DB::transaction(function () use ($journal, $payer, $type, $itemId, $price, $returnUrl) {
            User::lockRow($payer->id);

            // A second click is the same request. One that was announced as paid has to stay as it was.
            $payment = OpenPayment::query()->open()
                ->where('context_id', $journal->id)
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
                'payment_data' => new PaymentData($type, $journal->id, $price->amount, $price->currency, $payer->id, $itemId, $returnUrl),
            ]);
        });
    }
}
