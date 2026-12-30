<x-layout :$head>
    <div class="page page_message">
        <x-breadcrumbs :current="__('orcid.about.title')" />
        <h2>{{ __('orcid.about.title') }}</h2>
        <div class="description"><x-html :value="__('orcid.about.orcidExplanation')" /></div>
        <h3>{{ __('orcid.about.howAndWhy.title') }}</h3>
        <x-html :value="$howAndWhy" />
        <h3>{{ __('orcid.about.display.title') }}</h3>
        <div class="description"><x-html :value="$display[0]" />@isset($display[1])<x-icons.orcid style="width: 16px; height: 16px; margin: 0; vertical-align: baseline" /><x-html :value="$display[1]" />@endisset</div>
    </div>
</x-layout>
