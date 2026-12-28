<?php

namespace App\Actions\Payments;

use App\Exceptions\StateConflict;
use App\Mail\Subscriptions\PaymentAnnounced;
use App\Models\Journal;
use App\Models\OpenPayment;
use App\Models\Subscription;
use App\Models\User;
use App\Payments\PaymentMethods;
use Illuminate\Support\Facades\Mail;

/** The user has paid, but the application does not know whether the money arrives. The journal is told, once. */
final readonly class AnnouncePayment
{
    public function __construct(private PaymentMethods $methods) {}

    /** The user says that they have paid, e.g. by bank transfer. */
    public function handle(OpenPayment $payment, Journal $journal, User $payer): OpenPayment
    {
        if ($this->methods->toPay($payment, $journal)->isOnline()) {
            throw new StateConflict('payment_is_online', __('payment.error.notConfirmable'));
        }

        return $this->tellJournal($payment, $journal, $payer);
    }

    /** For methods whose provider holds a payment back. A manager confirms it when it is there. */
    public function tellJournal(OpenPayment $payment, Journal $journal, User $payer): OpenPayment
    {
        // The update decides who is first.
        $isFirst = OpenPayment::query()->whereKey($payment->id)->whereNull('date_announced')->update(['date_announced' => now()]) === 1;

        [$address, $name] = $this->contact($payment, $journal);

        if ($isFirst && filled($address)) {
            Mail::to($address, $name)->send(new PaymentAnnounced($journal, $payment, $payer));
        }

        return $payment->refresh();
    }

    /** @return array{string|null, string|null} address and name of who looks after what was paid for */
    private function contact(OpenPayment $payment, Journal $journal): array
    {
        return $payment->payment_type->itemClass() === Subscription::class
            ? $journal->subscriptionContact()
            : [$journal->contact_email, $journal->contact_name];
    }
}
