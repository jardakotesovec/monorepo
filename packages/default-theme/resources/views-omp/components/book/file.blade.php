@props([
    /** @var array{label: string, url: string} */
    'link',
])
<a href="{{ $link['url'] }}" class="cmp_download_link">
    {{ $link['label'] }}
</a>
