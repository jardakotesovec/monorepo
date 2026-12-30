<?php

namespace Funding;

use Illuminate\Database\Eloquent\Builder;
use Pkp\Core\Models\Context;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Submissions\AssignedAuthors;

/** Tells authors once that a funder is going to want a report. */
final readonly class ReportReminders
{
    public function __construct(private Notifier $notifier) {}

    /** @param int $daysBefore 0 for none */
    public function send(Context $context, int $daysBefore): void
    {
        if ($daysBefore === 0) {
            return;
        }

        Grant::query()
            ->whereNull(['report_date', 'reminded_at'])
            ->whereBetween('report_due_date', [today(), today()->addDays($daysBefore)])
            ->whereHas('submission', fn (Builder $submissions) => $submissions->whereBelongsTo($context))
            ->with('submission.context')
            ->eachById($this->remind(...), 100, 'grant_id');
    }

    /** Only who marks it tells them, so a second run at the same time does no harm. */
    private function remind(Grant $grant): void
    {
        if (Grant::query()->whereKey($grant->id)->whereNull('reminded_at')->update(['reminded_at' => now()]) === 0) {
            return;
        }

        $submission = $grant->submission;
        $this->notifier->send(FundingNotification::ReportDue, $submission->context, AssignedAuthors::of($submission), $submission,
            mail: fn () => new GrantReportDue($submission, $grant));
    }
}
