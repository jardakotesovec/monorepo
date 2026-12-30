{{-- The home page of a server. --}}
@props([
    /** @var Pkp\Core\Models\Context */
    'context',
    /** @var array{url: string, altText: string|null}|null */
    'image',
])

<div class="page_index_server">
    <x-slot-for name="home.before" />
    <x-home-block name="highlights" :of="$context" />
    @if ($image && ! $theme->option('use_homepage_image_as_header'))
        <img src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
    @endif
    <x-home-block name="announcement" :of="$context" />
    <x-archive-header :$context />
    <x-home-block name="latest-preprints" :of="$context" />
    <x-home-about :$context option="show_description_in_server_index" />
    <x-home-additional :$context />
</div>
