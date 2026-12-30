{{-- Texts of managers: the privacy statement, information for some readers, pages of their own. --}}
@php($requested = DefaultTheme\RequestedPage::of(request()))
@if ($requested->page === 'about' || $requested->page === 'information')
    <x-layout.basic :$head :$title :class="match (true) {
        $requested->page === 'information' => 'page_information',
        $requested->operation === 'privacy' => 'page_privacy',
        $requested->operation === 'aboutThisPublishingSystem' => 'page_about_publishing_system',
        default => null,
    }">
        @isset($editLink)
            <x-edit-link :to="$editLink" :name="__('manager.website.information')" />
        @endisset
        @if ($requested->page === 'information')
            <div class="description"><x-html :value="$text" trusted /></div>
        @elseif ($requested->operation === 'aboutThisPublishingSystem')
            <p><x-html :value="$text" trusted /></p>
        @else
            <x-html :value="$text" trusted />
        @endif
    </x-layout.basic>
@else
    {{-- A page that managers have made --}}
    <x-layout :$head>
        <x-breadcrumbs :current="$title" />
        <div class="page">
            <h1 class="page_title"><x-text :value="$title" /></h1>
            <x-html :value="$text" trusted />
        </div>
    </x-layout>
@endif
