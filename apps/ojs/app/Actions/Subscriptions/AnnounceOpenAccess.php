<?php

namespace App\Actions\Subscriptions;

use App\Jobs\TellReadersAboutOpenAccess;
use App\Models\Issue;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Queries\Audience;

/** Tells readers of issues that were for subscribers and are open to everybody from today, if the journal wants that. */
final readonly class AnnounceOpenAccess
{
    private const int DAYS_LATE = 7;

    public function __construct(private Audience $audience) {}

    public function handle(): void
    {
        Journal::query()->where('enabled', 1)->get()
            ->filter(fn (Journal $journal) => $journal->publishing_mode === PublishingMode::Subscription && $journal->enable_open_access_notification)
            ->each(fn (Journal $journal) => Issue::query()->published()
                ->where('journal_id', $journal->id)
                ->whereBetween('open_access_date', [today()->subDays(self::DAYS_LATE), now()])
                ->whereNull('date_open_access_notified')
                ->get()
                ->each($this->announce(...)));
    }

    private function announce(Issue $issue): void
    {
        // Two schedules at the same time send it once.
        $isFirst = Issue::query()->toBase()->where('issue_id', $issue->id)->whereNull('date_open_access_notified')
            ->update(['date_open_access_notified' => now()]) === 1;

        if ($isFirst) {
            $this->audience->of($issue->context()->firstOrFail())
                ->each(fn (array $userIds) => TellReadersAboutOpenAccess::dispatch($issue, $userIds));
        }
    }
}
