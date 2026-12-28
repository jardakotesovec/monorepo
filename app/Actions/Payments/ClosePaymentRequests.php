<?php

namespace App\Actions\Payments;

use App\Enums\NotificationType;
use App\Enums\PaymentType;
use App\Exceptions\StateConflict;
use App\Models\OpenPayment;
use App\Models\Subscription;
use App\Notifications\Notifier;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Query\Builder;

/** Nothing has to be paid for this any more, so nobody is reminded of it. */
final readonly class ClosePaymentRequests
{
    public function __construct(private Notifier $notifier) {}

    /** @param int|null $userId only those of this user */
    public function handle(PaymentType $type, int $itemId, ?int $userId = null): void
    {
        $this->close(OpenPayment::query()
            ->where('payment_type', $type)
            ->where('assoc_id', $itemId)
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->get());
    }

    /**
     * The subscription changes in a way that what was asked for it does not count any more.
     *
     * @param  bool  $evenAnnounced  also if somebody says they have paid
     */
    public function ofSubscription(Subscription $subscription, bool $evenAnnounced = false): void
    {
        $requests = $this->requestsOf([$subscription->id]);

        if (! $evenAnnounced && $requests->whereNotNull('date_announced')->isNotEmpty()) {
            throw new StateConflict('payment_announced', __('payment.error.announced'));
        }

        $this->close($requests);
    }

    /**
     * They are deleted.
     *
     * @param  list<int>|Builder  $ids  or a query for them
     */
    public function ofSubscriptions(array|Builder $ids): void
    {
        $this->close($this->requestsOf($ids));
    }

    /**
     * @param  list<int>|Builder  $ids
     * @return Collection<int, OpenPayment>
     */
    private function requestsOf(array|Builder $ids): Collection
    {
        return OpenPayment::query()->whereIn('payment_type', PaymentType::forItem(Subscription::class))->whereIn('assoc_id', $ids)->get();
    }

    /** @param Collection<int, OpenPayment> $requests */
    private function close(Collection $requests): void
    {
        $requests
            ->each(function (OpenPayment $payment) {
                $this->notifier->clear($payment, NotificationType::PaymentRequired);
                $payment->delete();
            });
    }
}
