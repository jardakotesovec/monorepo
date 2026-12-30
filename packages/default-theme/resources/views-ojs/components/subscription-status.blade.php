{{-- What a subscription is good for at present. It needs its type. --}}
@use('App\Enums\SubscriptionStatus')
@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Localization\Languages')
@use('Pkp\Core\Support\CurrentContext')
@props([
    /** @var App\Models\Subscription */
    'subscription',
    'element' => 'span',
])

@php
    // In some languages the message is only a label, without the place for the date.
    $until = function (string $key) use ($subscription) {
        $date = Dates::short($subscription->date_end, app(CurrentContext::class)->get());
        // Isolated, else the parts of the date change places from right to left.
        $date = Languages::isRightToLeft(app()->getLocale()) ? "\u{2066}$date\u{2069}" : $date;
        $text = __($key, ['date' => $date]);

        return str_contains($text, $date) ? $text : __('semicolon', ['label' => $text])." $date";
    };
    $neverEnds = $subscription->status === SubscriptionStatus::Active && ($subscription->type->neverExpires() || $subscription->date_end === null);
    $text = match (true) {
        $subscription->status !== SubscriptionStatus::Active => $subscription->status->label(),
        $neverEnds => __('subscriptionTypes.nonExpiring'),
        $subscription->hasEnded() => $until('user.subscriptions.expired'),
        default => $until('user.subscriptions.expires'),
    };
@endphp
{{-- As in 3.6, one that never ends has no colour in the list. --}}
<{{ $element }} {{ $neverEnds && $element === 'span' ? $attributes : $attributes->class($subscription->isInForce() ? 'subscription_active' : 'subscription_disabled') }}>{{ $text }}</{{ $element }}>
