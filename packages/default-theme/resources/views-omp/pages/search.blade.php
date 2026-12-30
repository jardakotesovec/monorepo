<x-layout.basic :$head :title="__('common.search')" class="page_search">
    @if ($results?->isEmpty())
        <div class="search_results" role="status">
            {{ __('catalog.noTitlesSearch', ['searchQuery' => $form->text]) }}
            <a href="#search-form">{{ __('search.searchAgain') }}</a>
        </div>
    @elseif ($results !== null)
        <x-slot-for name="search.results.before" :$form :$results />
        <div class="monograph_count">{{ __('catalog.browseTitles', ['numTitles' => $results->total()]) }}</div>
        <div class="search_results" role="status">
            {{ $results->total() > 1 ? __('catalog.foundTitlesSearch', ['searchQuery' => $form->text, 'number' => $results->total()]) : __('catalog.foundTitleSearch', ['searchQuery' => $form->text]) }}
            <a href="#search-form">{{ __('search.searchAgain') }}</a>
        </div>
        <x-book-list :books="$results" :$covers />
        <div class="cmp_pagination"><x-page-links :paginator="$results" /></div>
    @endif
    <a name="search-form"></a>
    <x-search-form :$form :action="$url" />
</x-layout.basic>
