<?php

namespace App\Counter;

use App\Models\Publication;

/** The journal or an article, with its numbers by month. */
final class ReportRow
{
    /** @var array<string, array<string, int>> by month (YYYYMM, or "total") and column */
    public array $numbers = [];

    public function __construct(
        public readonly ?int $submissionId = null,
        public readonly ?Publication $publication = null,
        public readonly ?string $datePublished = null,
        public readonly ?string $year = null,
        public readonly ?string $accessType = null,
    ) {}

    public function add(string $month, object $numbers): void
    {
        foreach (Metric::cases() as $metric) {
            $this->numbers[$month][$metric->column()] = ($this->numbers[$month][$metric->column()] ?? 0) + (int) $numbers->{$metric->column()};
        }
    }

    public function total(Metric $metric): int
    {
        return array_sum(array_column($this->numbers, $metric->column()));
    }

    public function inMonth(Metric $metric, string $month): int
    {
        return $this->numbers[$month][$metric->column()] ?? 0;
    }
}
