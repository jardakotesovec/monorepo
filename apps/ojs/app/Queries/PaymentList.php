<?php

namespace App\Queries;

use App\Enums\PaymentType;
use App\Models\Issue;
use App\Models\Subscription;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Pkp\Core\Models\CompletedPayment;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\ReviewAssignment;
use Pkp\Core\Models\Submission;
use Pkp\Core\Models\User;
use Pkp\Core\Support\SearchPhrase;

/**
 * Payments that a journal has received or waits for, the latest first.
 *
 * Without the fees for submissions that the reader of the list reviews
 * anonymously: who pays has written it.
 */
final readonly class PaymentList
{
    /** @param list<PaymentType> $types all if empty */
    public function __construct(private Journal $journal, private User $reader, private array $types = [], private ?string $search = null) {}

    /** @return Builder<CompletedPayment> */
    public function completed(): Builder
    {
        return $this->filter(CompletedPayment::query())->orderByDesc('timestamp')->orderByDesc('completed_payment_id');
    }

    /**
     * Those that somebody says they have paid come first.
     *
     * @return Builder<OpenPayment>
     */
    public function open(): Builder
    {
        return $this->filter(OpenPayment::query()->open())
            ->orderByRaw('case when date_announced is null then 1 else 0 end')
            ->orderByDesc('queued_payment_id');
    }

    /**
     * What was paid for, for people. By payment type and id, e.g. "7-12".
     *
     * @param  iterable<CompletedPayment|OpenPayment>  $payments
     * @return array<string, string>
     */
    public static function names(iterable $payments): array
    {
        $payments = collect($payments);
        $ids = fn (string $class) => $payments->filter(fn ($payment) => $payment->payment_type->itemClass() === $class)->pluck('assoc_id')->unique()->all();

        /** @var Collection<int, Submission> $submissions */
        $submissions = Submission::query()->with('currentPublication')->findMany($ids(Submission::class));
        /** @var Collection<int, Issue> $issues */
        $issues = Issue::query()->findMany($ids(Issue::class));
        /** @var Collection<int, Subscription> $subscriptions */
        $subscriptions = Subscription::query()->with('type')->findMany($ids(Subscription::class));

        return $payments->mapWithKeys(fn ($payment) => ["{$payment->payment_type->value}-$payment->assoc_id" => match ($payment->payment_type->itemClass()) {
            Submission::class => (string) $submissions->find($payment->assoc_id)?->currentPublication?->title,
            Issue::class => (string) $issues->find($payment->assoc_id)?->identification(),
            Subscription::class => (string) $subscriptions->find($payment->assoc_id)?->type->name,
            default => '',
        }])->all();
    }

    /**
     * @template T of CompletedPayment|OpenPayment
     *
     * @param  Builder<T>  $query
     * @return Builder<T>
     */
    private function filter(Builder $query): Builder
    {
        $query->where('context_id', $this->journal->id)
            ->when($this->types, fn (Builder $query) => $query->whereIn('payment_type', $this->types))
            ->whereNot(fn (Builder $query) => $query
                ->whereIn('payment_type', [PaymentType::Publication, PaymentType::Submission, PaymentType::FastTrack])
                ->whereNotNull('assoc_id')
                ->whereIn('assoc_id', ReviewAssignment::query()->select('submission_id')->active()->hidingAuthors()
                    ->where('reviewer_id', $this->reader->id)))
            ->with('user');

        foreach (SearchPhrase::words($this->search) as $word) {
            $pattern = SearchPhrase::containing($word);
            $query->whereHas('user', fn (Builder $users) => $users->where(fn (Builder $query) => $query
                ->whereLike('username', $pattern)
                ->orWhereLike('email', $pattern)
                ->orWhereHas('settingRows', fn (Builder $rows) => $rows->whereIn('setting_name', ['givenName', 'familyName'])->whereLike('setting_value', $pattern))));
        }

        return $query;
    }
}
