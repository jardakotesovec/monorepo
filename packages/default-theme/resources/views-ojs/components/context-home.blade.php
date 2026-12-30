{{-- The home page of a journal. --}}
@props([
    /** @var Pkp\Core\Models\Context */
    'context',
    /** @var array{url: string, altText: string|null}|null */
    'image',
])
{{-- What the managers have chosen: 1 the current issue, 2 the latest articles, 3 the categories. Null if it is stored empty. --}}
@php($chosen = $theme->option('journal_content_organization') ?? [])

<div class="page_index_journal">
    <x-slot-for name="home.before" />
    <x-home-block name="highlights" :of="$context" />
    @if ($image && ! $theme->option('use_homepage_image_as_header'))
        <div class="homepage_image"><img src="{{ $image['url'] }}" alt="{{ $image['altText'] }}"></div>
    @endif
    @if (in_array('3', $chosen))
        <x-home-block name="categories" :of="$context" />
    @endif
    <x-home-about :$context option="show_description_in_journal_index" />
    <x-home-block name="announcement" :of="$context" />
    @if (in_array('2', $chosen))
        <x-home-block name="latest-articles" :of="$context" />
    @endif
    @if (in_array('1', $chosen))
        <x-home-block name="issue-toc" :of="$context" />
    @endif
    <x-home-additional :$context />
</div>
