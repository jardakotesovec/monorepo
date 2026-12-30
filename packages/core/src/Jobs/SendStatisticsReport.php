<?php

namespace Pkp\Core\Jobs;

use Carbon\CarbonImmutable;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Enums\Role;
use Pkp\Core\Mail\News\StatisticsReport;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\User;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Queries\Statistics\EditorialReport;
use Pkp\Core\Queries\Statistics\EditorialStatistics;
use Pkp\Core\Queries\Statistics\UserStatistics;
use Pkp\Core\Support\Csv;
use Pkp\Core\Support\CurrentContext;
use Pkp\Core\Usage\Period;

/** Tells the editors of a context what happened in a month. */
final class SendStatisticsReport implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    // Never twice to the same people.
    public int $tries = 1;

    public bool $deleteWhenMissingModels = true;

    /** @param string $month YYYY-MM */
    public function __construct(private readonly Context $context, private readonly string $month) {}

    public function uniqueId(): string
    {
        return "{$this->context->id}-$this->month";
    }

    public function handle(Notifier $notifier, CurrentContext $current, UserStatistics $users): void
    {
        if (! $this->context->enabled || ! $this->context->editorial_stats_email) {
            return;
        }

        $editors = User::query()->inRole($this->context, ...Role::deciding())->get();

        if ($editors->isEmpty()) {
            return;
        }

        $month = CarbonImmutable::createFromFormat('!Y-m', $this->month);
        $report = new EditorialReport(new EditorialStatistics($this->context), new Period($month, $month->endOfMonth()->startOfDay()));
        $table = $current->run($this->context, fn () => Csv::text([
            ...$report->activeTable(),
            [],
            ...$report->table($month->translatedFormat('F, Y')),
            [],
            ...$users->table($this->context),
        ]));

        $notifier->send(NotificationType::EditorialReport, $this->context, $editors, $this->context, mail: fn () => new StatisticsReport(
            $this->context,
            $month,
            received: $report->inPeriod['submissionsReceived'],
            // Without a review nobody accepts anything, and the letter tells how many were posted.
            accepted: $report->inPeriod['submissionsAccepted'] ?? $report->inPeriod['submissionsPublished'],
            declined: $report->inPeriod['submissionsDeclined'],
            skipped: $report->inPeriod['submissionsSkipped'],
            total: $report->total['submissionsReceived'],
        )->attachData($table, 'editorial-report.csv', ['mime' => 'text/csv']));
    }
}
