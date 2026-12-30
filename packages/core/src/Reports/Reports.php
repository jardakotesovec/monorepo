<?php

namespace Pkp\Core\Reports;

use Pkp\Core\Extensions\Contracts\Report;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;

/** The reports that the current context can use. */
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
    public function for(User $user, Context $context): array
    {
        return array_values(array_filter($this->all(), fn (Report $report) => $user->accessIn($context)->has($report->permission())));
    }

    public function find(string $name): ?Report
    {
        return array_find($this->all(), fn (Report $report) => $report->name() === $name);
    }
}
