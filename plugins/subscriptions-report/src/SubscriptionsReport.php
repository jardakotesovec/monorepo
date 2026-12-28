<?php

namespace SubscriptionsReport;

use App\Access\JournalPermission;
use App\Extensions\Contracts\Report;
use App\Localization\CountryNames;
use App\Models\Institution;
use App\Models\Journal;
use App\Models\Subscription;
use App\Models\User;
use App\Reports\ReportRequest;
use App\Support\Html;
use Generator;

/** Two tables, one below the other: the subscriptions of readers and those of institutions. */
final class SubscriptionsReport implements Report
{
    public function name(): string
    {
        return 'subscriptions';
    }

    public function title(): string
    {
        return __('plugins.reports.subscriptions.displayName');
    }

    public function description(): string
    {
        return __('plugins.reports.subscriptions.description');
    }

    /** It has the addresses of the subscribers. */
    public function permission(): JournalPermission
    {
        return JournalPermission::ManageSubscriptions;
    }

    public function options(Journal $journal, User $user): array
    {
        return [];
    }

    public function rows(ReportRequest $request): Generator
    {
        $subscription = [
            'common.id', 'subscriptions.status', 'common.type', 'subscriptionTypes.format', 'manager.subscriptions.dateStart', 'manager.subscriptions.dateEnd',
            'manager.subscriptions.membership', 'manager.subscriptions.referenceNumber', 'common.notes',
        ];
        $address = ['common.mailingAddress', 'common.country', 'user.email', 'user.phone'];
        $all = Subscription::query()->whereBelongsTo($request->journal, 'journal')->with('type', 'user');

        yield [__('subscriptionManager.individualSubscriptions')];
        yield array_map(__(...), [...$subscription, 'user.name', ...$address]);

        foreach ($all->clone()->individual()->lazyById(200, 'subscription_id') as $one) {
            yield [...$this->subscription($one), ...$this->person($one->user)];
        }

        yield [];
        yield [__('subscriptionManager.institutionalSubscriptions')];
        yield array_map(__(...), [
            ...$subscription, 'manager.subscriptions.institutionName', 'plugins.reports.subscriptions.institutionMailingAddress', 'manager.subscriptions.domain',
            'plugins.reports.subscriptions.ipRanges', 'manager.subscriptions.contact', ...$address,
        ]);

        foreach ($all->clone()->institutional()->with('institutionalSubscription.institution.ipRanges')->lazyById(200, 'subscription_id') as $one) {
            yield [...$this->subscription($one), ...$this->institution($one), ...$this->person($one->user)];
        }
    }

    /** @return list<mixed> */
    private function subscription(Subscription $subscription): array
    {
        $type = $subscription->type;

        return [
            $subscription->id,
            $subscription->status->label(),
            "{$type->name} - {$type->durationText()} - {$type->price()}",
            $type->format->label(),
            $subscription->date_start?->toDateString(),
            $subscription->date_end?->toDateString(),
            $subscription->membership,
            $subscription->reference_number,
            Html::text($subscription->notes),
        ];
    }

    /** @return list<mixed> */
    private function institution(Subscription $subscription): array
    {
        $institution = $subscription->institutionalSubscription?->institution;

        return [
            $institution instanceof Institution ? $institution->name->best() : null,
            Html::text($subscription->institutionalSubscription?->mailing_address),
            $subscription->institutionalSubscription?->domain,
            $institution instanceof Institution ? $institution->ipRanges->pluck('ip_string')->implode("\n") : null,
        ];
    }

    /** @return list<mixed> */
    private function person(?User $user): array
    {
        return [
            $user?->name(),
            Html::text($user?->mailing_address),
            $user?->country === null ? null : CountryNames::all()[$user->country] ?? $user->country,
            $user?->email,
            $user?->phone,
        ];
    }
}
