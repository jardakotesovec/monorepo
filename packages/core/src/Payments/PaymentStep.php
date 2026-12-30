<?php

namespace Pkp\Core\Payments;

/** What somebody who wants to pay does next: go to an address, or read how to pay. */
final readonly class PaymentStep
{
    private function __construct(public ?string $url, public ?string $instructions) {}

    public static function goTo(string $url): self
    {
        return new self($url, null);
    }

    /** @param string $instructions text with line breaks, may have simple markup */
    public static function read(string $instructions): self
    {
        return new self(null, $instructions);
    }
}
