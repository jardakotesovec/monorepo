<?php

namespace App\Payments;

use App\Enums\PaymentType;

/** What has to be paid, by whom and for what, while the payment is open. */
final readonly class PaymentData
{
    public function __construct(
        public PaymentType $type,
        public int $journalId,
        /** Decimal number with two places, like the amounts in the database. */
        public string $amount,
        public ?string $currency,
        public ?int $userId = null,
        /** Id of the thing that is paid for, see PaymentType::itemClass(). */
        public ?int $itemId = null,
        /** Where the user goes on after paying. */
        public ?string $returnUrl = null,
    ) {}
}
