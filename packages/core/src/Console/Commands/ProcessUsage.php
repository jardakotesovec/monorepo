<?php

namespace Pkp\Core\Console\Commands;

use Carbon\CarbonImmutable;
use Pkp\Core\Jobs\CompileMonthlyUsage;
use Pkp\Core\Jobs\ProcessUsageLog;
use Pkp\Core\Usage\MonthlyUsage;
use Pkp\Core\Usage\UsageFiles;

final class ProcessUsage extends ApplicationCommand
{
    protected $signature = 'app:usage:process
        {--month= : Count this month (YYYYMM) again from its logs, also those in the archive}
        {--force : Do not ask}';

    protected $description = 'Count what readers have opened, from the logs of the days before today';

    public function handle(UsageFiles $files, MonthlyUsage $months): int
    {
        if ($month = $this->option('month')) {
            return $this->repeat((string) $month, $files);
        }

        $waiting = $files->waiting();
        $unfinished = [];

        foreach ($waiting as $name => $path) {
            ProcessUsageLog::dispatch($name, $path);
            $unfinished[UsageFiles::dateOf($name)->format('Ym')] = true;
        }

        // The days of a month are deleted when none of its logs is left.
        foreach ($months->finishedMonths() as $month) {
            if (! isset($unfinished[$month])) {
                CompileMonthlyUsage::dispatch($month, deleteDays: true);
            }
        }

        $this->info(sprintf('%d logs to count.', count($waiting)));

        return self::SUCCESS;
    }

    private function repeat(string $month, UsageFiles $files): int
    {
        if (preg_match('/^\d{4}(0[1-9]|1[0-2])$/D', $month) !== 1) {
            $this->error('Write the month as YYYYMM, e.g. 202601.');

            return self::INVALID;
        }

        $logs = $files->ofMonth($month);
        $first = CarbonImmutable::createFromFormat('!Ym', $month);
        $days = (int) $first->diffInDays(min($first->addMonth(), today()));
        $this->line(sprintf('There are logs of %d of the %d days. Days without a log can lose what was counted before.', count($logs), $days));

        if ($logs === [] || ! ($this->option('force') || $this->confirm('Count this month again?'))) {
            return self::FAILURE;
        }

        foreach ($logs as $name => $path) {
            ProcessUsageLog::dispatch($name, $path, isRepeated: true);
        }

        return self::SUCCESS;
    }
}
