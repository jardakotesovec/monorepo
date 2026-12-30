<?php

namespace Pkp\Core\Payments;

use BackedEnum;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Model;

/**
 * What a payment is for, stored in `payment_type`. The same number is something else in each application, so each has an
 * enum of its own, and names it in ApplicationDefinition::casts() for OpenPayment and CompletedPayment.
 */
interface PaymentKind extends BackedEnum
{
    /** For people. */
    public function label(): string;

    /** @return class-string<Model>|null the kind of thing that is paid for, whose id is in `assoc_id`. Null if it is none */
    public function itemClass(): ?string;

    /** What is paid for, in the words of an email. */
    public function describe(?int $itemId): string;

    /** @return array{string|null, string|null} address and name of who looks after payments of this kind */
    public function contactIn(Context $context): array;
}
