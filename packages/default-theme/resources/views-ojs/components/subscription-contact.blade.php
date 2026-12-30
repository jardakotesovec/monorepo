{{-- Who answers questions about subscriptions, and what the journal tells about them. --}}
@props([
    /** @var Pkp\Core\Models\Context */
    'context',
])

<div class="cmp_subscription_contact">
    @if (! $context->subscription_additional_information->isEmpty())
        <div class="description"><x-html :value="$context->subscription_additional_information" trusted /></div>
    @endif
    @if (filled($context->subscription_name) || filled($context->subscription_phone) || filled($context->subscription_email))
        <div class="contact">
            <h3>{{ __('about.subscriptionsContact') }}</h3>
            @if (filled($context->subscription_name))
                <div class="name">{{ $context->subscription_name }}</div>
            @endif
            @if (filled($context->subscription_mailing_address))
                <div class="address"><x-html :value="nl2br($context->subscription_mailing_address)" /></div>
            @endif
            @if (filled($context->subscription_phone))
                <div class="phone">
                    <span class="label">{{ __('about.contact.phone') }}</span>
                    <span class="value" dir="ltr">{{ $context->subscription_phone }}</span>
                </div>
            @endif
            @if (filled($context->subscription_email))
                <div class="email"><a href="mailto:{{ $context->subscription_email }}">{{ $context->subscription_email }}</a></div>
            @endif
        </div>
    @endif
</div>
