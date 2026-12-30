@props(['heading', 'cover', 'url'])

<div class="item cover_image">
    <div class="sub_item">
        @if ($url)
            {{-- Of the issue. A link needs a name, also if the picture has none. --}}
            <a href="{{ $url }}" @if (blank($cover['altText'])) aria-label="{{ __('issue.issue') }}" @endif><img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] }}"></a>
        @else
            <img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] }}">
        @endif
    </div>
</div>
