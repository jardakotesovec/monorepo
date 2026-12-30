<?php

namespace Pkp\Core\Dois;

/** What a registration agency answered to a deposit. */
final readonly class DepositReceipt
{
    private function __construct(public bool $isRegistered, public ?string $message, public ?string $reference) {}

    /**
     * @param  string|null  $message  for the managers, as plain text
     * @param  string|null  $reference  how the agency calls this deposit
     */
    public static function registered(?string $message = null, ?string $reference = null): self
    {
        return new self(true, $message, $reference);
    }

    /**
     * The agency has the data and tells later whether it is registered. With a
     * reference it is asked again, see ChecksDeposits.
     */
    public static function pending(?string $message = null, ?string $reference = null): self
    {
        return new self(false, $message, $reference);
    }
}
