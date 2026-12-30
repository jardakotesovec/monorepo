<?php

namespace App\Enums;

use Pkp\Core\Models\CompletedPayment;

/** What became of the fee that an author pays for publication. */
enum PublicationFeeStatus: string
{
    case Paid = 'paid';

    /** An editor let the author off. */
    case Waived = 'waived';
    case Unpaid = 'unpaid';

    public static function of(?CompletedPayment $payment): self
    {
        return match (true) {
            $payment === null => self::Unpaid,
            $payment->isWaiver() => self::Waived,
            default => self::Paid,
        };
    }
}
