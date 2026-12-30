<?php

namespace Pkp\Core\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use Pkp\Core\Models\CompletedPayment;

/** Somebody has paid. Whoever listens gives them what they paid for, and can refuse the payment: it is the same transaction. */
final readonly class PaymentReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(public CompletedPayment $payment) {}
}
