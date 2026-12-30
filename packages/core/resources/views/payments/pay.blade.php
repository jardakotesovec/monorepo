@use('Pkp\Core\Localization\Dates')
<x-layout.system :title="__('common.payment')">
    <div class="system-form">
        @include('payments.details')

        @if ($obstacle)
            <p>{{ $obstacle }}</p>
        @elseif ($payment->date_announced)
            <p>{{ __('payment.announcedOn', ['date' => Dates::long($payment->date_announced, $context)]) }}</p>
        @endif

        @if ($instructions !== null)
            <div>
                <h2 class="system-form-legend">{{ $method->title() }}</h2>
                <div class="system-instructions" dir="auto"><x-html :value="$instructions" /></div>
            </div>
            @if ($payment->date_announced === null)
                <form method="post" action="{{ route('payment.announce', [$context, $payment]) }}">
                    @csrf
                    <x-system.buttons><x-system.button>{{ __('payment.announce') }}</x-system.button></x-system.buttons>
                </form>
            @endif
        @elseif ($method !== null && $payment->date_announced === null)
            <form method="post" action="{{ route('payment.begin', [$context, $payment]) }}">
                @csrf
                <p>{{ __('payment.continueWith', ['method' => $method->title()]) }}</p>
                <x-system.buttons><x-system.button>{{ __('payment.payNow') }}</x-system.button></x-system.buttons>
            </form>
        @endif

        <x-system.button :href="$url" kind="link">{{ __('common.back') }}</x-system.button>
    </div>
</x-layout.system>
