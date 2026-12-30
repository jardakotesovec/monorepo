<?php

namespace App\Payments;

use App\Enums\AccessReason;
use Pkp\Core\Payments\Price;

/** Whether a reader can open a full text, and if not, what would help. */
final readonly class AccessDecision
{
    private function __construct(
        public bool $granted,
        public AccessReason $reason,
        /** What this article alone costs. Null if it cannot be bought. */
        public ?Price $articlePrice = null,
        /** What the whole issue costs. Null if it cannot be bought. */
        public ?Price $issuePrice = null,
    ) {}

    public static function grant(AccessReason $reason): self
    {
        return new self(true, $reason);
    }

    public static function refuse(AccessReason $reason, ?Price $articlePrice = null, ?Price $issuePrice = null): self
    {
        return new self(false, $reason, $articlePrice, $issuePrice);
    }

    /** @return array<string, mixed> for the API */
    public function toArray(): array
    {
        return [
            'isGranted' => $this->granted,
            'reason' => $this->reason->value,
            'articlePrice' => $this->articlePrice?->toArray(),
            'issuePrice' => $this->issuePrice?->toArray(),
        ];
    }
}
