{{--
One entry with its name.

    <x-metadata-blocks.default slug="keywords" :$heading :title="__('article.subject')">…</x-metadata-blocks.default>
--}}
@props([
    /** Of the class names */
    'slug',
    'heading',
    'title' => null,
])

<section class="item {{ str_replace('-', '_', $slug) }}">
    @if (filled($title))
        <{{ $heading }} class="label">{{ $title }}</{{ $heading }}>
    @endif
    <div class="value">{{ $slot }}</div>
</section>
