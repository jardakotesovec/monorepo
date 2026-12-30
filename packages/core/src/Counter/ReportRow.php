<?php

namespace Pkp\Core\Counter;

use Pkp\Core\Models\Publication;

/** The context or a work, with its numbers by month. */
final class ReportRow
{
    /** @var array<string, array<string, int>> by month (YYYYMM, or "total") and name in the standard */
    public private(set) array $numbers = [];

    /** @param Publication|null $publication the current version of the work, null for all of the context */
    public function __construct(
        public readonly ?Publication $publication = null,
        public readonly ?string $datePublished = null,
        public readonly ?string $year = null,
        public readonly ?string $accessType = null,
        public readonly ?string $sectionType = null,
    ) {}

    /** @param array<string, array<string, int>> $numbers by month and name */
    public function add(array $numbers): self
    {
        foreach ($numbers as $month => $ofMonth) {
            foreach ($ofMonth as $metric => $number) {
                $this->numbers[$month][$metric] = $this->inMonth($metric, (string) $month) + $number;
            }
        }

        return $this;
    }

    public function total(string $metric): int
    {
        return array_sum(array_column($this->numbers, $metric));
    }

    public function inMonth(string $metric, string $month): int
    {
        return $this->numbers[$month][$metric] ?? 0;
    }
}
