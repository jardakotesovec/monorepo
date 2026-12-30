<section class="article-section cited-by">
    <h3 class="article-section-title" id="cited-by">{{ __('plugins.generic.crossref.citedBy') }}</h3>
    <div class="article-section-content">
        <p>
            {{ __('plugins.generic.crossref.citedBy.thisArticleHasBeenCited') }}
            <strong>{{ count($citing) }}</strong>
            <x-html :value="__('plugins.generic.crossref.citedBy.timesAccordingTo')" />
        </p>
        @if ($citing !== [])
            <x-reveal :lines="20" :label="__('plugins.generic.crossref.citedBy.viewCitingArticles')">
                <ul class="cited-by-list" id="cited-by-list">
                    @foreach ($citing as $article)
                        <li>
                            <strong>{{ $article['title'] }}</strong>
                            <span>{{ $article['authors'] }}</span>
                            <span>{{ implode('. ', $article['source']) }}</span>
                            @if ($article['doi'] !== null)
                                <a class="link" href="https://doi.org/{{ $article['doi'] }}">https://doi.org/{{ $article['doi'] }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </x-reveal>
            {{-- Only a script can copy, and it shows the button. --}}
            <button class="button" type="button" data-copy-from="cited-by-list" data-needs-script hidden>
                <x-icons.copy />
                {{ __('plugins.generic.crossref.citedBy.copyCitationDetails') }}
                <span class="copied" role="status" hidden>{{ __('common.copied') }}</span>
            </button>
        @endif
    </div>
</section>
