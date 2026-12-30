<?php

namespace Tests\Feature\Review;

use PHPUnit\Framework\Attributes\DataProvider;
use Pkp\Core\Actions\Review\SendReviewReminders;
use Pkp\Core\Enums\SubmissionLogEvent;
use Pkp\Core\Enums\WorkflowStage;
use Pkp\Core\Models\ReviewAssignment;

final class ReviewReminderTest extends ReviewTestCase
{
    /** @return array<string, array{int, int}> day relative to the due date, reminders sent on it */
    public static function days(): array
    {
        return [
            'too early' => [-4, 0],
            'three days before' => [-3, 1],
            'on the day' => [0, 0],
            'one day late' => [1, 0],
            'two days late' => [2, 1],
            'long after' => [30, 1],
        ];
    }

    #[DataProvider('days')]
    public function test_reminders_go_out_around_the_due_date(int $day, int $sent): void
    {
        $this->journal->update([
            'num_days_before_review_response_reminder_due' => 3, 'num_days_after_review_response_reminder_due' => 2,
            'num_days_before_review_submit_reminder_due' => 3, 'num_days_after_review_submit_reminder_due' => 2,
        ]);
        $due = today()->addDays(60);
        $this->travelTo(today()->subDay(), fn () => $this->review(['date_response_due' => $due, 'date_due' => $due->copy()->addDays(100)]));
        $this->travelTo(today()->subDay(), fn () => $this->accepted(['date_response_due' => today(), 'date_due' => $due]));
        $this->travelTo($due->copy()->addDays($day)->setTime(3, 0));

        $this->assertSame(2 * $sent, $this->remindNow());
        // Only once.
        $this->assertSame(0, $this->remindNow());
        $this->travel(1)->hours();
        $this->assertSame(0, $this->remindNow());

        if ($sent) {
            $this->assertSame(2, $this->submission->eventLog()->where('event_type', SubmissionLogEvent::ReviewerRemindedAutomatically)->count());
            $this->assertSame(2, ReviewAssignment::whereNotNull('date_reminded')->where('reminder_was_automatic', 1)->count());
        }
    }

    public function test_one_before_and_one_after(): void
    {
        $this->journal->update(['num_days_before_review_submit_reminder_due' => 3, 'num_days_after_review_submit_reminder_due' => 2]);
        $due = today()->addDays(10);
        $this->accepted(['date_due' => $due]);
        $sent = [];

        for ($day = 0; $day <= 20; $day++) {
            $this->travelTo(today()->addDay()->setTime(3, 0));
            $sent[] = $this->remindNow();
        }

        $this->assertSame(2, array_sum($sent));
    }

    public function test_nobody_is_reminded_of_something_that_is_not_to_do(): void
    {
        $this->journal->update(['num_days_after_review_response_reminder_due' => 1, 'num_days_after_review_submit_reminder_due' => 1]);
        $late = ['date_response_due' => today()->subDays(9), 'date_due' => today()->subDays(9)];
        $this->review([...$late, 'declined' => true]);
        $this->accepted([...$late, 'cancelled' => true]);
        $this->submitted($late);
        $this->assertSame(0, $this->remindNow());

        $open = $this->accepted($late);
        $this->submission->update(['stage_id' => WorkflowStage::Copyediting]);
        $this->assertSame(0, $this->remindNow());
        $this->submission->update(['stage_id' => WorkflowStage::Review]);
        $open->reviewer->update(['disabled' => true]);
        $this->assertSame(0, $this->remindNow());
        $this->journal->update(['enabled' => false]);
        $open->reviewer->update(['disabled' => false]);
        $this->assertSame(0, $this->remindNow());
        $this->journal->update(['enabled' => true, 'num_days_after_review_submit_reminder_due' => 0]);
        $this->assertSame(0, $this->remindNow());
    }

    /**
     * The number of emails.
     *
     * @phpstan-impure
     */
    private function remindNow(): int
    {
        $before = $this->sentMail()->count();
        app(SendReviewReminders::class)->handle();

        return $this->sentMail()->count() - $before;
    }
}
