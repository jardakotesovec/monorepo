{{-- Who answers questions about subscriptions, and what the journal tells about them. --}}
@props([
    /** @var Pkp\Core\Models\Context */
    'context',
])

@if (filled($context->subscription_name) || filled($context->subscription_email) || filled($context->subscription_phone) || filled($context->subscription_mailing_address))
    <x-notice {{ $attributes->class('subscription-contact') }}>
        <x-slot:title><h2>{{ __('about.subscriptionsContact') }}</h2></x-slot>
        <ul class="plain-list page-contact-person">
            @if (filled($context->subscription_name))
                <li>{{ $context->subscription_name }}</li>
            @endif
            @if (filled($context->subscription_mailing_address))
                <li class="page-contact-address"><bdi><x-html :value="$context->subscription_mailing_address" /></bdi></li>
            @endif
            @if (filled($context->subscription_phone))
                <li>{{ __('semicolon', ['label' => __('about.contact.phone')]) }} <span dir="ltr">{{ $context->subscription_phone }}</span></li>
            @endif
            @if (filled($context->subscription_email))
                <li><a href="mailto:{{ $context->subscription_email }}">{{ $context->subscription_email }}</a></li>
            @endif
        </ul>
    </x-notice>
@endif
@if (! $context->subscription_additional_information->isEmpty())
    <div class="html-text">
        <x-html :value="$context->subscription_additional_information" trusted />
    </div>
@endif
