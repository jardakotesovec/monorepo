<?php

namespace App\Notifications;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Pkp\Core\Extensions\Contracts\NotificationOwner;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\Submission;

/** Leads to the page where it is paid. */
final class PaymentNotifications implements NotificationOwner
{
    public function model(): string
    {
        return OpenPayment::class;
    }

    /**
     * The submissions that a fee is asked for.
     *
     * @param  Collection<int, covariant Model>  $owners
     */
    public function load(Collection $owners): void
    {
        /** @var Collection<int, OpenPayment> $owners */
        $id = fn (OpenPayment $payment) => $payment->payment_type?->itemClass() === Submission::class ? $payment->assoc_id : null;
        $ids = $owners->map($id)->filter();

        if ($ids->isNotEmpty()) {
            $submissions = Submission::query()->with('currentPublication')->findMany($ids)->keyBy('submission_id');
            $owners->each(fn (OpenPayment $payment) => $payment->setRelation('submission', $submissions->get($id($payment))));
        }
    }

    public function url(Model $owner, Journal $journal): string
    {
        return url("$journal->path/payment/pay/{$owner->getKey()}");
    }
}
