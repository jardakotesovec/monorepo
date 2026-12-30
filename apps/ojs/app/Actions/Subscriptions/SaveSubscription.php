<?php

namespace App\Actions\Subscriptions;

use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Mail\Subscriptions\SubscriptionCreated;
use App\Models\Subscription;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Pkp\Core\Actions\Payments\ClosePaymentRequests;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\User;

/** Add or change a subscription of a reader or an institution. */
final readonly class SaveSubscription
{
    private const array OF_INSTITUTION = ['institution_id', 'mailing_address', 'domain'];

    public function __construct(private ClosePaymentRequests $closeRequests) {}

    /**
     * @param  Subscription  $subscription  an empty one with its journal to add one
     * @param  array<string, mixed>  $values  by attribute name, those of the institution included
     * @param  bool  $notify  send the subscriber an email about it
     */
    public function handle(Subscription $subscription, array $values, bool $notify = false): Subscription
    {
        return DB::transaction(function () use ($subscription, $values, $notify) {
            // Two requests at once must not give a reader two subscriptions.
            Journal::lockRow($subscription->journal_id);

            $subscription->forceFill(Arr::except($values, self::OF_INSTITUTION));
            // The reader can be buying one at the same time.
            User::lockRow($subscription->user_id);

            // What was asked for another type does not pay for this one. And if somebody has seen the money, nobody has to confirm it.
            $isSettled = $subscription->isDirty('status') && $subscription->status === SubscriptionStatus::Active;

            if ($subscription->exists && ($isSettled || $subscription->isDirty('type_id'))) {
                $this->closeRequests->handle(PaymentType::forItem(Subscription::class), $subscription->id);
            }

            $subscription->load('type');

            if ($subscription->type->neverExpires()) {
                $subscription->forceFill(['date_start' => null, 'date_end' => null]);
            }

            if (! $subscription->type->institutional && $this->hasAnother($subscription)) {
                throw ValidationException::withMessages(['userId' => __('manager.subscriptions.form.subscriptionExists')]);
            }

            $subscription->save();

            if ($subscription->type->institutional) {
                $subscription->institutionalSubscription()->updateOrCreate([], Arr::only($values, self::OF_INSTITUTION));
            }

            $subscription->load(['user', 'institutionalSubscription.institution.ipRanges']);

            if ($notify) {
                Mail::to($subscription->user)->send(new SubscriptionCreated($subscription));
            }

            return $subscription;
        });
    }

    private function hasAnother(Subscription $subscription): bool
    {
        return Subscription::query()->individual()
            ->where('journal_id', $subscription->journal_id)
            ->where('user_id', $subscription->user_id)
            ->when($subscription->exists, fn ($query) => $query->whereKeyNot($subscription->id))
            ->exists();
    }
}
