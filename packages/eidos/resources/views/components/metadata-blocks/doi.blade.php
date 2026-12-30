@props(['heading', 'url'])

<x-metadata-blocks.default slug="doi" :$heading :title="__('doi.readerDisplayName')">
    <a href="{{ $url }}" class="link">{{ $url }}</a>
</x-metadata-blocks.default>
