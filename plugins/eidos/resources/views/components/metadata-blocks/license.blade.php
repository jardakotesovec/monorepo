@props(['heading', 'license', 'copyright', 'terms'])

<x-metadata-blocks.default slug="license" :$heading :title="__('submission.license')">
    @if ($license)
        @if ($license->mark())
            <div class="metadata-license-badge">
                @if ($copyright)
                    <div class="metadata-license-copyright-holder">{{ $copyright }}</div>
                @endif
                <a class="metadata-license-mark" rel="license" href="{{ $license->url }}">{{ $license->mark() }}</a>
                @if ($license->statement())
                    <x-html :value="$license->statement()" />
                @endif
            </div>
        @else
            <div class="metadata-license-url">
                <a class="link" rel="license" href="{{ $license->url }}">{{ $copyright ?? __('submission.license') }}</a>
            </div>
        @endif
    @endif
    @if (! $terms->isEmpty())
        <div class="metadata-license-terms"><x-html :value="$terms" trusted /></div>
    @endif
</x-metadata-blocks.default>
