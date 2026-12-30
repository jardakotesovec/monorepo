<?php

namespace App\Actions\Subscriptions;

use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use App\Models\Subscription;
use App\Models\SubscriptionType;
use Illuminate\Support\Facades\DB;
use Pkp\Core\Actions\Payments\ClosePaymentRequests;
use Pkp\Core\Actions\Payments\RequestPayment;
use Pkp\Core\Enums\PublishingMode;
use Pkp\Core\Exceptions\StateConflict;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Institution;
use Pkp\Core\Models\InstitutionIpRange;
use Pkp\Core\Models\OpenPayment;
use Pkp\Core\Models\User;
use Pkp\Core\Payments\PaymentMethods;

/** A reader subscribes, or subscribes for an institution. The subscription is good once it is paid. */
final readonly class BuySubscription
{
    public function __construct(
        private PaymentMethods $methods,
        private RequestPayment $requestPayment,
        private ExtendSubscription $extend,
        private ClosePaymentRequests $closeRequests,
    ) {}

    /**
     * @param  array{name: string, mailing_address: string|null, domain: string|null, ip_ranges: list<string>}|null  $institution
     * @return OpenPayment|null null if it costs nothing
     */
    public function handle(Journal $journal, User $user, SubscriptionType $type, ?string $membership, ?array $institution, ?string $returnUrl): ?OpenPayment
    {
        if ($journal->publishing_mode !== PublishingMode::Subscription) {
            throw new StateConflict('no_subscriptions', __('payment.error.notOffered'));
        }

        $method = $this->methods->of($journal) ?? throw new StateConflict('payments_disabled', __('payment.error.notConfigured'));

        return DB::transaction(function () use ($journal, $user, $type, $membership, $institution, $returnUrl, $method) {
            User::lockRow($user->id);

            $subscription = $type->institutional ? null : $journal->subscriptions()->getQuery()->individual()->with('type')->firstWhere('user_id', $user->id);

            // Another type would replace what has been paid. Renewing goes on.
            if ($subscription && ! $subscription->isReplaceable()) {
                throw new StateConflict('subscription_exists', __('manager.subscriptions.form.subscriptionExists'));
            }

            // Neither the price of another type nor that of a renewal pays for it.
            if ($subscription && ($subscription->type_id !== $type->id || ! $subscription->status->isAwaitingPayment())) {
                $this->closeRequests->unlessAnnounced(PaymentType::forItem(Subscription::class), $subscription->id);
            }

            $subscription ??= new Subscription(['journal_id' => $journal->id, 'user_id' => $user->id]);
            $subscription->forceFill([
                'type_id' => $type->id,
                'status' => $method->isOnline() ? SubscriptionStatus::AwaitingOnlinePayment : SubscriptionStatus::AwaitingManualPayment,
                'date_start' => $type->neverExpires() ? null : today(),
                'date_end' => $type->neverExpires() ? null : today(),
                'membership' => $membership,
            ])->save();
            $subscription->setRelation('type', $type);

            if ($type->institutional) {
                $subscription->institutionalSubscription()->create([
                    'institution_id' => $this->institution($journal, $user, $institution)->id,
                    'mailing_address' => $institution['mailing_address'],
                    'domain' => $institution['domain'],
                ]);
            }

            $price = $type->price();

            if ((float) $price->amount === 0.0) {
                $this->extend->handle($subscription);

                return null;
            }

            return $this->requestPayment->handle($journal, $user, PaymentType::PurchaseSubscription, $subscription->id, $price, $returnUrl);
        });
    }

    /**
     * The one that the user subscribed for before, if it has the same name and network.
     *
     * @param  array{name: string, ip_ranges: list<string>}  $values
     */
    private function institution(Journal $journal, User $user, array $values): Institution
    {
        $known = $journal->institutions()
            ->whereIn('institution_id', $journal->subscriptions()->toBase()
                ->join('institutional_subscriptions', 'institutional_subscriptions.subscription_id', 'subscriptions.subscription_id')
                ->where('subscriptions.user_id', $user->id)
                ->select('institution_id'))
            ->with('ipRanges')
            ->get()
            ->first(fn (Institution $institution) => in_array($values['name'], $institution->name->all(), true)
                && $institution->ipRanges->pluck('ip_string')->sort()->values()->all() === collect($values['ip_ranges'])->map(fn (string $range) => trim($range))->sort()->values()->all());

        if ($known) {
            return $known;
        }

        $institution = $journal->institutions()->create(['name' => [$journal->primary_locale => $values['name']]]);
        $institution->ipRanges()->saveMany(array_map(InstitutionIpRange::fromText(...), $values['ip_ranges']));

        return $institution;
    }
}
