<?php

namespace App\Usage;

/** How often an article was read since it is online. */
final readonly class ArticleUsageNumbers
{
    /** @param array<string, int> $downloadsByMonth the oldest first, e.g. 2026-01, without gaps until the present month */
    public function __construct(
        public int $views,
        public int $downloads,
        public array $downloadsByMonth,
    ) {}
}
