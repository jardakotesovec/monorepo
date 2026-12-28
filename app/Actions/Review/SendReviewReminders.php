<?php

namespace App\Actions\Review;

use App\Models\Journal;
use App\Models\ReviewAssignment;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reminds reviewers some days before and after a date they were given, as the
 * journal has set it. Each of the four reminders goes out once at most.
 */
final readonly class SendReviewReminders
{
    public function __construct(private RemindReviewer $remind) {}

    public function handle(): void
    {
        Journal::query()->where('enabled', 1)->get()->each(function (Journal $journal) {
            $this->remind($journal, 'date_response_due', 'date_notified',
                $journal->num_days_before_review_response_reminder_due,
                $journal->num_days_after_review_response_reminder_due);
            $this->remind($journal, 'date_due', 'date_confirmed',
                $journal->num_days_before_review_submit_reminder_due,
                $journal->num_days_after_review_submit_reminder_due);
        });
    }

    /**
     * @param  string  $due  the column with the date
     * @param  string  $since  the column with the time from which on the reviewer had to do this. Earlier reminders were about something else
     * @param  int|null  $daysBefore  none if null or 0
     * @param  int|null  $daysAfter  none if null or 0
     */
    private function remind(Journal $journal, string $due, string $since, ?int $daysBefore, ?int $daysAfter): void
    {
        if (! $daysBefore && ! $daysAfter) {
            return;
        }

        $this->unfinished($journal)
            ->whereNull('date_confirmed', not: $since === 'date_confirmed')
            ->where(fn (Builder $query) => $query
                ->when($daysBefore, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query
                    ->where($due, '>', today())
                    ->where($due, '<', today()->addDays($daysBefore + 1))
                    ->where(fn (Builder $query) => $query->whereNull('date_reminded')->orWhereColumn('date_reminded', '<', $since))))
                ->when($daysAfter, fn (Builder $query) => $query->orWhere(fn (Builder $query) => $query
                    ->where($due, '<', today()->subDays($daysAfter - 1))
                    // Also one of an editor on the day after will do.
                    ->where(fn (Builder $query) => $query
                        ->whereNull('date_reminded')
                        ->orWhereColumn('date_reminded', '<', $since)
                        ->orWhereColumn('date_reminded', '<=', $due)))))
            ->with(['submission.journal', 'reviewer'])
            ->eachById(fn (ReviewAssignment $review) => $this->remind->automatically($review), 100, 'review_id');
    }

    /** @return Builder<ReviewAssignment> */
    private function unfinished(Journal $journal): Builder
    {
        return ReviewAssignment::query()->active()
            ->whereNull('date_completed')
            ->whereHas('reviewer', fn (Builder $reviewers) => $reviewers->where('disabled', 0))
            ->whereHas('submission', fn (Builder $submissions) => $submissions
                ->where('context_id', $journal->id)
                ->inReview());
    }
}
