{{-- The home page of a press. --}}
@props([
    /** @var Pkp\Core\Models\Context */
    'context',
    /** @var array{url: string, altText: string|null}|null */
    'image',
])

<div class="page page_homepage">
    <x-slot-for name="home.before" />
    <x-home-block name="highlights" :of="$context" />
    @if ($image && ! $theme->option('use_homepage_image_as_header'))
        <img src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
    @endif
    <x-home-about :$context option="show_description_in_press_index" />
    <x-home-block name="featured-books" :of="$context" />
    <x-home-block name="new-releases" :of="$context" />
    <x-home-block name="announcement" :of="$context" />
    <x-home-additional :$context />
</div>
