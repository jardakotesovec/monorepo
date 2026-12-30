<?php

namespace App\Website;

use App\Payments\AccessDecision;

/** One way to read an article or issue, as `<x-galley-link>` shows it. */
final readonly class GalleyLink
{
    public function __construct(
        public int $id,
        /** E.g. "PDF". */
        public string $label,
        public string $url,
        /** Name of the icon: pdf, html, spreadsheet, remote, other. The view shows a padlock if the reader has no access. */
        public string $icon,
        public bool $isSupplementary,
        public AccessDecision $access,
    ) {}

    /** Beside the subscription there is something to buy. */
    public function isForSale(): bool
    {
        return $this->price() !== null;
    }

    /** What opens it: the price of the article, or else of the whole issue. Null if the reader has access or cannot buy it. */
    public function price(): ?string
    {
        return $this->access->granted ? null : ($this->access->articlePrice ?? $this->access->issuePrice)?->inParentheses();
    }
}
