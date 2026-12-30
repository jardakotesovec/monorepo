{{-- The citation itself, not only a button for it. Other styles take its place, see citation.js. --}}
@props([
    /** @var CitationStyles\WorkCitation */
    'citation',
])
@php($downloads = $citation->downloads())

<div class="item citation">
    <section class="sub_item citation_display">
        <h2 class="label">{{ __('submission.howToCite') }}</h2>
        <div class="value">
            <div id="citationOutput" role="region" aria-live="polite">{!! $citation->html() !!}</div>
            <div class="citation_formats">
                <button type="button" class="citation_formats_button label" aria-controls="cslCitationFormats" aria-expanded="false">{{ __('submission.howToCite.citationFormats') }}</button>
                <div id="cslCitationFormats" class="citation_formats_list" aria-hidden="true">
                    <ul class="citation_formats_styles">
                        @foreach ($citation->styles() as $style => $url)
                            <li><a rel="nofollow" aria-controls="citationOutput" href="{{ $url }}" data-json-href="{{ $url }}&amp;return=json">{{ __("plugins.generic.citationStyleLanguage.style.$style") }}</a></li>
                        @endforeach
                    </ul>
                    @if ($downloads !== [])
                        <div class="label">{{ __('submission.howToCite.downloadCitation') }}</div>
                        <ul class="citation_formats_styles">
                            @foreach ($downloads as $format => $url)
                                <li><a href="{{ $url }}" rel="nofollow"><span class="fa fa-download"></span> {{ __("plugins.generic.citationStyleLanguage.download.$format") }}</a></li>
                            @endforeach
                        </ul>
                    @endif
                </div>
                @vite('packages/default-theme/resources/js/citation.js', 'build-site')
            </div>
        </div>
    </section>
</div>
