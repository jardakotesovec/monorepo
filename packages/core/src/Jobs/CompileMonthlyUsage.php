<?php

namespace Pkp\Core\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Pkp\Core\Usage\MonthlyUsage;

/** Adds up the usage of a month. Done again after every new day. */
final class CompileMonthlyUsage implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $uniqueFor = 4 * 3600;

    public int $tries = 10;

    /** @param string $month YYYYMM */
    public function __construct(private readonly string $month, private readonly bool $deleteDays = false) {}

    public function uniqueId(): string
    {
        return $this->month.($this->deleteDays ? '-last' : '');
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new WithoutOverlapping($this->month)->releaseAfter(60)->expireAfter(3600)];
    }

    public function handle(MonthlyUsage $usage): void
    {
        $usage->compile($this->month, $this->deleteDays);
    }
}
