{{-- Who answers questions about subscriptions, and what the journal tells about them. --}}
@props([
    /** @var App\Models\Journal */
    'journal',
])

@if (filled($journal->subscription_name) || filled($journal->subscription_email) || filled($journal->subscription_phone) || filled($journal->subscription_mailing_address))
    <x-notice {{ $attributes->class('subscription-contact') }}>
        <x-slot:title><h2>{{ __('about.subscriptionsContact') }}</h2></x-slot>
        <ul class="plain-list page-contact-person">
            @if (filled($journal->subscription_name))
                <li>{{ $journal->subscription_name }}</li>
            @endif
            @if (filled($journal->subscription_mailing_address))
                <li class="page-contact-address"><bdi><x-html :value="$journal->subscription_mailing_address" /></bdi></li>
            @endif
            @if (filled($journal->subscription_phone))
                <li>{{ __('semicolon', ['label' => __('about.contact.phone')]) }} <span dir="ltr">{{ $journal->subscription_phone }}</span></li>
            @endif
            @if (filled($journal->subscription_email))
                <li><a href="mailto:{{ $journal->subscription_email }}">{{ $journal->subscription_email }}</a></li>
            @endif
        </ul>
    </x-notice>
@endif
@if (! $journal->subscription_additional_information->isEmpty())
    <div class="html-text">
        <x-html :value="$journal->subscription_additional_information" trusted />
    </div>
@endif
