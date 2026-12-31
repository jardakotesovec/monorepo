@use('Illuminate\Support\Arr')
<x-layout.basic :$head :title="__('submission.howToCite')">
    <p><a class="link" href="{{ $back }}"><x-title :value="$title" /></a></p>

    <div class="citation" data-citation>
        <div class="citation-text" id="citation-text" dir="auto"><x-html :value="$citation" /></div>

        {{-- Only a script can copy, and it shows the button. --}}
        <button class="button citation-copy" type="button" data-copy-from="citation-text" data-needs-script hidden>
            <x-icons.copy />
            {{ __('submission.howToCite.copyToClipboard') }}
            <span class="copied" role="status" hidden>{{ __('common.copied') }}</span>
        </button>

        @if (Arr::except($styles, $active) !== [])
            <nav aria-labelledby="citation-styles">
                <h2 class="citation-heading" id="citation-styles">{{ __('submission.howToCite.citationFormats') }}</h2>
                <ul class="citation-choices">
                    @foreach ($styles as $style => $url)
                        <li>
                            <a class="citation-choice" href="{{ $url }}" rel="nofollow" data-loads-citation @if ($style === $active) aria-current="true" @endif>{{ __("plugins.generic.citationStyleLanguage.style.$style") }}</a>
                        </li>
                    @endforeach
                </ul>
            </nav>
        @endif

        @if ($downloads !== [])
            <div>
                <h2 class="citation-heading">{{ __('submission.howToCite.downloadCitation') }}</h2>
                <ul class="citation-choices">
                    @foreach ($downloads as $format => $url)
                        <li><a class="citation-choice" href="{{ $url }}" rel="nofollow">{{ __("plugins.generic.citationStyleLanguage.download.$format") }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</x-layout.basic>
