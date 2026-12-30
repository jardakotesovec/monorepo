<x-layout.basic :$head :title="__('common.search')" class="page_search">
    {{-- As in 3.6 there is no choice of a server. --}}
    <x-search-form :$form :action="$url" :choices="[...$choices, 'contexts' => null]" />

    @if ($results !== null)
        <x-slot-for name="search.results.before" :$form :$results />
        <h2 class="pkp_screen_reader">{{ __('search.searchResults') }}</h2>
        @if ($results->isEmpty())
            <ul class="search_results"></ul>
            <span role="status"><div class="cmp_notification notice">{{ __('search.noResults') }}</div></span>
        @else
            <div class="pkp_screen_reader" role="status">
                {{ $results->total() === 1 ? __('search.searchResults.foundSingle') : __('search.searchResults.foundPlural', ['count' => $results->total()]) }}
            </div>
            <ul class="search_results">
                @foreach ($results as $preprint)
                    <li><x-preprint-summary :$preprint heading="h3" :show-galleys="false" /></li>
                @endforeach
            </ul>
            <div class="cmp_pagination"><x-page-links :paginator="$results" /></div>
        @endif
    @endif
</x-layout.basic>
