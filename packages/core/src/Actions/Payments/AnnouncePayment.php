<?php

namespace Pkp\Core\Actions\Payments;

use Illuminate\Support\Facades\Mail;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Mail\Payments\PaymentAnnounced;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentMethods;

/** The user has paid, but the application does not know whether the money arrives. Who looks after the payments is told, once. */
final readonly class AnnouncePayment
{
    public function __construct(private PaymentMethods $methods) {}

    /** The user says that they have paid, e.g. by bank transfer. */
    public function handle(OpenPayment $payment, Context $context, User $payer): OpenPayment
    {
        if ($this->methods->toPay($payment, $context)->isOnline()) {
            throw new StateConflict('payment_is_online', __('payment.error.notConfirmable'));
        }

        return $this->tellContext($payment, $context, $payer);
    }

    /** For methods whose provider holds a payment back. Somebody confirms it when it is there. */
    public function tellContext(OpenPayment $payment, Context $context, User $payer): OpenPayment
    {
        // The update decides who is first.
        $isFirst = OpenPayment::query()->whereKey($payment->id)->whereNull('date_announced')->update(['date_announced' => now()]) === 1;

        [$address, $name] = $payment->payment_type->contactIn($context);

        if ($isFirst && filled($address)) {
            Mail::to($address, $name)->send(new PaymentAnnounced($context, $payment, $payer));
        }

        return $payment->refresh();
    }
}
