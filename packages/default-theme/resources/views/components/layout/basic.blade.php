{{--
Pages with a title and what is under it: about, contact, pages that managers wrote.

<x-layout.basic :head="$head" :title="__('about.contact')" class="page_contact">
    <x-html :value="$text" trusted />
</x-layout.basic>
--}}
@props([
    'head',
    /** Of the page. It can be longer than that in $head */
    'title',
    'subtitle' => null,
    /** Instead of the way from the home page */
    'breadcrumbs' => null,
    /** See x-layout */
    'isSecret' => false,
])

<x-layout :$head :$isSecret>
    <div {{ $attributes->class('page') }}>
        @if ($breadcrumbs)
            {{ $breadcrumbs }}
        @else
            <x-breadcrumbs :current="$title" />
        @endif
        <h1><x-text :value="$title" /></h1>
        {{ $subtitle }}
        {{ $slot }}
    </div>
</x-layout>
