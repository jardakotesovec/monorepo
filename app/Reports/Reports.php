<?php

namespace App\Reports;

use App\Extensions\Contracts\Report;
use App\Extensions\Extensions;
use App\Models\Journal;
use App\Models\User;

/** The reports that the current journal can use. */
final readonly class Reports
{
    public function __construct(private Extensions $extensions) {}

    /** @return list<Report> by title */
    public function all(): array
    {
        $reports = $this->extensions->all(Report::class);
        usort($reports, fn (Report $a, Report $b) => strcoll($a->title(), $b->title()));

        return $reports;
    }

    /** @return list<Report> */
    public function for(User $user, Journal $journal): array
    {
        return array_values(array_filter($this->all(), fn (Report $report) => $user->accessIn($journal)->has($report->permission())));
    }

    public function find(string $name): ?Report
    {
        return array_find($this->all(), fn (Report $report) => $report->name() === $name);
    }
}
