<?php

namespace App\Events;

use App\Models\CompletedPayment;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/** Somebody has paid, and has what they paid for. */
final readonly class PaymentReceived
{
    use Dispatchable, SerializesModels;

    public function __construct(public CompletedPayment $payment) {}
}
