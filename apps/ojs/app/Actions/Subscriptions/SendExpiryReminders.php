<?php

namespace App\Actions\Subscriptions;

use App\Enums\SubscriptionStatus;
use App\Mail\Subscriptions\SubscriptionExpired;
use App\Mail\Subscriptions\SubscriptionExpiredLastNotice;
use App\Mail\Subscriptions\SubscriptionExpiresSoon;
use App\Mail\Subscriptions\SubscriptionMail;
use App\Models\Subscription;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Models\Context as Journal;

/**
 * Tells subscribers some time before and after the end of their subscription,
 * as the journal has set it. Each reminder goes out once, a few days late if
 * the schedule did not run.
 */
final class SendExpiryReminders
{
    private const int DAYS_LATE = 7;

    public function handle(): void
    {
        Journal::query()->where('enabled', 1)->get()
            ->filter(fn (Journal $journal) => $journal->publishing_mode === PublishingMode::Subscription)
            ->each(function (Journal $journal) {
                foreach ($this->reminders($journal) as [$dayOf, $mail]) {
                    $this->remind($journal, $dayOf, $mail);
                }
            });
    }

    /**
     * The earliest first, so that of two that are late the second one counts.
     *
     * @return list<array{callable(CarbonImmutable): CarbonImmutable, class-string<SubscriptionMail>}> the day of the reminder, from the last day of the subscription
     */
    private function reminders(Journal $journal): array
    {
        $months = fn (?int $count, int $direction) => $count ? fn (CarbonImmutable $end) => $end->addMonthsNoOverflow($direction * $count) : null;
        $weeks = fn (?int $count, int $direction) => $count ? fn (CarbonImmutable $end) => $end->addWeeks($direction * $count) : null;

        return array_values(array_filter([
            [$months($journal->num_months_before_subscription_expiry_reminder, -1), SubscriptionExpiresSoon::class],
            [$weeks($journal->num_weeks_before_subscription_expiry_reminder, -1), SubscriptionExpiresSoon::class],
            [$weeks($journal->num_weeks_after_subscription_expiry_reminder, 1), SubscriptionExpired::class],
            [$months($journal->num_months_after_subscription_expiry_reminder, 1), SubscriptionExpiredLastNotice::class],
        ], fn (array $reminder) => $reminder[0] !== null));
    }

    /**
     * @param  callable(CarbonImmutable): CarbonImmutable  $dayOf
     * @param  class-string<SubscriptionMail>  $mail
     */
    private function remind(Journal $journal, callable $dayOf, string $mail): void
    {
        Subscription::query()
            ->where('journal_id', $journal->id)
            ->where('status', SubscriptionStatus::Active)
            // No reminder is further away than a year.
            ->whereBetween('date_end', [today()->subMonths(13), today()->addMonths(13)])
            ->whereHas('type', fn ($type) => $type->whereNotNull('duration'))
            ->whereHas('user', fn ($user) => $user->where('disabled', 0))
            ->with(['type', 'user'])
            ->eachById(function (Subscription $subscription) use ($journal, $dayOf, $mail) {
                $day = $dayOf(CarbonImmutable::instance($subscription->date_end)->startOfDay());

                if ($day->isFuture() || $day < today()->subDays(self::DAYS_LATE) || ! $this->claim($subscription, $day)) {
                    return;
                }

                Mail::to($subscription->user)->send(new $mail($subscription->setRelation('context', $journal)));
            }, 200, 'subscription_id');
    }

    /** False if somebody else was faster, or the reminder was sent before. */
    private function claim(Subscription $subscription, CarbonImmutable $day): bool
    {
        return Subscription::query()->whereKey($subscription->id)
            ->where(fn ($query) => $query->whereNull('date_reminded')->orWhere('date_reminded', '<', $day->toDateString()))
            ->update(['date_reminded' => $day->toDateString()]) === 1;
    }
}
