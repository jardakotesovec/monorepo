@props(['heading', 'license', 'copyright', 'terms'])

<div class="item copyright">
    <{{ $heading }} class="label">{{ __('submission.license') }}</{{ $heading }}>
    @if ($license?->statement())
        @if ($copyright)
            <p>{{ $copyright }}</p>
        @endif
        <a href="{{ $license->url }}" rel="license"><img src="{{ Vite::asset("packages/default-theme/resources/images/licenses/{$license->badge()}.png", 'build-site') }}" alt="{{ $license->mark() }}"></a>
        <x-html :value="$license->statement()" />
    @elseif ($license)
        <a href="{{ $license->url }}" class="copyright">{{ $copyright ?? __('submission.license') }}</a>
    @endif
    <x-html :value="$terms" trusted />
</div>
