@props(['heading', 'statement'])

<section class="item dataAvailability" id="data-availability-statement">
    <{{ $heading }} class="label">{{ __('submission.dataAvailability') }}</{{ $heading }}>
    <x-html :value="$statement" />
</section>
