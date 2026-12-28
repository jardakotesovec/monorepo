@props(['image'])

<div {{ $attributes }}>
    <img class="header-desktop-image" src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
</div>
