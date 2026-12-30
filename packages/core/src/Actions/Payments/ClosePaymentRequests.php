<?php

namespace Pkp\Core\Actions\Payments;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as Query;
use Pkp\Core\Enums\NotificationType;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Notifications\Notifier;
use Pkp\Core\Payments\PaymentKind;

/** Nothing has to be paid for this any more, so nobody is reminded of it. */
final readonly class ClosePaymentRequests
{
    public function __construct(private Notifier $notifier) {}

    /**
     * @param  PaymentKind|list<PaymentKind>  $types
     * @param  int|list<int>|Query  $itemIds  or a query for them
     * @param  int|null  $userId  only those of this user
     */
    public function handle(PaymentKind|array $types, int|array|Query $itemIds, ?int $userId = null): void
    {
        $this->requests($types, $itemIds)
            ->when($userId, fn (Builder $query) => $query->where('user_id', $userId))
            ->get()
            ->each(function (OpenPayment $payment) {
                $this->notifier->clear($payment, NotificationType::PaymentRequired);
                $payment->delete();
            });
    }

    /**
     * The same, unless somebody says that they have paid.
     *
     * @param  PaymentKind|list<PaymentKind>  $types
     */
    public function unlessAnnounced(PaymentKind|array $types, int $itemId): void
    {
        if ($this->requests($types, $itemId)->whereNotNull('date_announced')->exists()) {
            throw new StateConflict('payment_announced', __('payment.error.announced'));
        }

        $this->handle($types, $itemId);
    }

    /**
     * @param  PaymentKind|list<PaymentKind>  $types
     * @param  int|list<int>|Query  $itemIds
     * @return Builder<OpenPayment>
     */
    private function requests(PaymentKind|array $types, int|array|Query $itemIds): Builder
    {
        return OpenPayment::query()
            ->whereIn('payment_type', is_array($types) ? $types : [$types])
            ->whereIn('assoc_id', is_int($itemIds) ? [$itemIds] : $itemIds);
    }
}
