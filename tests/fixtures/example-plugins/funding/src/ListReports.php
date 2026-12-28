<?php

namespace Funding;

use App\Models\Journal;
use App\Support\CurrentJournal;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Builder;

final class ListReports extends Command
{
    protected $signature = 'funding:reports {journal : Its path}';

    protected $description = 'List the reports that funders are waiting for';

    public function handle(CurrentJournal $current): int
    {
        $journal = Journal::query()->where('path', $this->argument('journal'))->firstOrFail();

        // There is no journal in a command. Settings, fields and listeners of plugins need one.
        $current->run($journal, fn () => $this->table(['Submission', 'Funder', 'Due'], Grant::query()
            ->whereNull('report_date')->whereNotNull('report_due_date')
            ->whereHas('submission', fn (Builder $submissions) => $submissions->whereBelongsTo($journal))
            ->orderBy('report_due_date')->get()
            ->map(fn (Grant $grant) => [$grant->submission_id, $grant->funder, $grant->report_due_date->toDateString()])));

        return self::SUCCESS;
    }
}
