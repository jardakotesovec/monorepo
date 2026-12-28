{{-- The error in the list leads here. --}}
<div id="altcha">
    <altcha-widget challengejson="{{ json_encode($challenge) }}" floating></altcha-widget>
    <script src="{{ asset('vendor/altcha/altcha.js') }}" type="module" async defer></script>
    <noscript><p>{{ __('common.captcha.needsScript') }}</p></noscript>
</div>
