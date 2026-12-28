<?php

namespace App\Jobs;

use App\Enums\NotificationType;
use App\Enums\Role;
use App\Mail\News\StatisticsReport;
use App\Models\Journal;
use App\Models\User;
use App\Notifications\Notifier;
use App\Queries\Statistics\EditorialReport;
use App\Queries\Statistics\EditorialStatistics;
use App\Queries\Statistics\UserStatistics;
use App\Support\Csv;
use App\Support\CurrentJournal;
use App\Usage\Period;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Tells the editors of a journal what happened in a month. */
final class SendStatisticsReport implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    // Never twice to the same people.
    public int $tries = 1;

    public bool $deleteWhenMissingModels = true;

    /** @param string $month YYYY-MM */
    public function __construct(private readonly Journal $journal, private readonly string $month) {}

    public function uniqueId(): string
    {
        return "{$this->journal->id}-$this->month";
    }

    public function handle(Notifier $notifier, CurrentJournal $current, UserStatistics $users): void
    {
        if (! $this->journal->enabled || ! $this->journal->editorial_stats_email) {
            return;
        }

        $editors = User::query()->inRole($this->journal, ...Role::deciding())->get();

        if ($editors->isEmpty()) {
            return;
        }

        $month = CarbonImmutable::createFromFormat('!Y-m', $this->month);
        $report = new EditorialReport(new EditorialStatistics($this->journal), new Period($month, $month->endOfMonth()->startOfDay()));
        $table = $current->run($this->journal, fn () => Csv::text([
            ...$report->activeTable(),
            [],
            ...$report->table($month->translatedFormat('F, Y')),
            [],
            ...$users->table($this->journal),
        ]));

        $notifier->send(NotificationType::EditorialReport, $this->journal, $editors, $this->journal, mail: fn () => new StatisticsReport(
            $this->journal,
            $month,
            received: $report->inPeriod['submissionsReceived'],
            accepted: $report->inPeriod['submissionsAccepted'],
            declined: $report->inPeriod['submissionsDeclined'],
            skipped: $report->inPeriod['submissionsSkipped'],
            total: $report->total['submissionsReceived'],
        )->attachData($table, 'editorial-report.csv', ['mime' => 'text/csv']));
    }
}
