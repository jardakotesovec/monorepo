<x-layout.basic :$head :title="__('orcid.about.title')">
    <div class="html-text">
        <p><x-html :value="__('orcid.about.orcidExplanation')" /></p>
        <h2>{{ __('orcid.about.howAndWhy.title') }}</h2>
        <p><x-html :value="$howAndWhy" /></p>
        <h2>{{ __('orcid.about.display.title') }}</h2>
        <p><x-html :value="$display[0]" />@isset($display[1])<span class="orcid-about-icon"><x-icons.orcid /></span><x-html :value="$display[1]" />@endisset</p>
    </div>
</x-layout.basic>
