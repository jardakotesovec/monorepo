{{-- What cites the article. It stands beside the text, below the citation: see @stack in pages/article. --}}
@push('beside-article')
    <section class="item crossref-cited-by">
        <h2 class="label" id="cited-by">{{ __('plugins.generic.crossref.citedBy') }}</h2>
        <div class="CrossrefCitedBy__label">
            <span>{{ __('plugins.generic.crossref.citedBy.thisArticleHasBeenCited') }}</span>
            <strong>{{ count($citing) }}</strong>
            <span><x-html inline :value="__('plugins.generic.crossref.citedBy.timesAccordingTo')" /></span>
        </div>
        <button class="CrossrefCitedBy__viewCitations" type="button" data-opens="citing-articles">{{ __('plugins.generic.crossref.citedBy.viewCitingArticles') }}</button>
        <x-dialog id="citing-articles" :title="__('plugins.generic.crossref.citedBy.title')">
            <div class="CrossrefCitedByModal">
                <p class="CrossrefCitedByModal__count">{{ __('plugins.generic.crossref.citedBy.citationCount', ['count' => count($citing)]) }}</p>
                @if ($citing !== [])
                    <div class="CrossrefCitedByModal__citationsWrapper">
                        <ul class="CrossrefCitedByModal__citationsList" id="citing-articles-list" role="list">
                            @foreach ($citing as $article)
                                <li class="CrossrefCitedByModal__citationsListItem">
                                    <div class="CrossrefCitedByModal__citationsListItemContent">
                                        <h3 class="CrossrefCitedByModal__citationTitle">{{ $article['title'] }}</h3>
                                        <p class="CrossrefCitedByModal__citationAuthors">{{ $article['authors'] }}</p>
                                        <p class="CrossrefCitedByModal__citationSource">
                                            @foreach ($article['source'] as $part)
                                                <span>{{ $part }}</span>
                                                @if (! $loop->last)
                                                    <span class="CrossrefCitedByModal__citationSourceDelimiter">.</span>
                                                @endif
                                            @endforeach
                                        </p>
                                        @if ($article['doi'] !== null)
                                            <p class="CrossrefCitedByModal__citationDoi"><a href="https://doi.org/{{ $article['doi'] }}">doi.org/{{ $article['doi'] }}</a></p>
                                        @endif
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                <div class="CrossrefCitedByModal__actions">
                    @if ($citing !== [])
                        {{-- Only a script can copy, and it shows the button. --}}
                        <button class="PkpButton" type="button" data-copy-from="citing-articles-list" data-needs-script hidden>
                            {{ __('plugins.generic.crossref.citedBy.copyCitationDetails') }}
                            <span class="copied" role="status" hidden>{{ __('common.copied') }}</span>
                        </button>
                    @endif
                    <form method="dialog"><button class="PkpButton">{{ __('common.close') }}</button></form>
                </div>
            </div>
        </x-dialog>
    </section>
@endpush
