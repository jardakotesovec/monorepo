{{--
Pages of text: about, contact, pages that managers wrote.

<x-layout.basic :head="$head" :title="__('about.contact')">
    <x-html :value="$text" trusted />
</x-layout.basic>
--}}
@props([
    'head',
    /** Of the page. It can be longer than that in $head */
    'title',
    'subtitle' => null,
])

<x-layout :$head {{ $attributes->class(['page-container', 'page-container-sm', 'page-basic']) }}>
    <div class="page-heading">
        <h1 class="page-title"><x-text :value="$title" /></h1>
        @if ($subtitle)
            <div class="page-subtitle">{{ $subtitle }}</div>
        @endif
    </div>
    <div class="page-content">
        {{ $slot }}
    </div>
</x-layout>
