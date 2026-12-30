@props(['heading', 'statement'])

<section class="item fundingStatement" id="funding-statement">
    <{{ $heading }} class="label">{{ __('submission.fundingStatement') }}</{{ $heading }}>
    <x-html :value="$statement" />
</section>
