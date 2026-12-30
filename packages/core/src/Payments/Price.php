<?php

namespace Pkp\Core\Payments;

use Stringable;

/** An amount of money, exact to two decimal places. */
final readonly class Price implements Stringable
{
    public string $amount;

    public function __construct(string|int|float $amount, public ?string $currency)
    {
        $this->amount = number_format((float) $amount, 2, '.', '');
    }

    /** @return array{amount: string, currency: string|null} */
    public function toArray(): array
    {
        return ['amount' => $this->amount, 'currency' => $this->currency];
    }

    /** E.g. "(CAD 12.00)", behind the name of what is sold. */
    public function inParentheses(): string
    {
        return __('reader.purchasePrice', ['price' => $this->amount, 'currency' => (string) $this->currency]);
    }

    public function __toString(): string
    {
        return trim("$this->amount $this->currency");
    }
}
