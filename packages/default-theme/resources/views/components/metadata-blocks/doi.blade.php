@props(['heading', 'url'])

<section class="item doi">
    <{{ $heading }} class="label">
        {{ __('semicolon', ['label' => __('doi.readerDisplayName')]) }}
    </{{ $heading }}>
    <span class="value"><a href="{{ $url }}">{{ $url }}</a></span>
</section>
