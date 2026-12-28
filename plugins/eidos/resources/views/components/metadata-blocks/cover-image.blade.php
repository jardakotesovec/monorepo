@props(['heading', 'cover', 'url'])

<x-metadata-blocks.default slug="cover-image" :$heading>
    @if ($url)
        {{-- Of the issue. A link needs a name, also if the picture has none. --}}
        <a class="metadata-cover-link" href="{{ $url }}" @if (blank($cover['altText'])) aria-label="{{ __('issue.issue') }}" @endif><img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] }}" @if ($cover['width']) width="{{ $cover['width'] }}" height="{{ $cover['height'] }}" @endif></a>
    @else
        <img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] }}" @if ($cover['width']) width="{{ $cover['width'] }}" height="{{ $cover['height'] }}" @endif>
    @endif
</x-metadata-blocks.default>
