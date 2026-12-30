<?php

namespace Funding;

use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context;
use Pkp\Core\Support\CurrentContext;

final class ListReports extends Command
{
    protected $signature = 'funding:reports {context : Its path}';

    protected $description = 'List the reports that funders are waiting for';

    public function handle(CurrentContext $current): int
    {
        $context = Context::query()->where('path', $this->argument('context'))->firstOrFail();

        // There is no context in a command. Settings, fields and listeners of plugins need one.
        $current->run($context, fn () => $this->table(['Submission', 'Funder', 'Due'], Grant::query()
            ->whereNull('report_date')->whereNotNull('report_due_date')
            ->whereHas('submission', fn (Builder $submissions) => $submissions->whereBelongsTo($context))
            ->orderBy('report_due_date')->get()
            ->map(fn (Grant $grant) => [$grant->submission_id, $grant->funder, $grant->report_due_date->toDateString()])));

        return self::SUCCESS;
    }
}
