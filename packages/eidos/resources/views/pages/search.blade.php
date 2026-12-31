@php($hasResults = $results !== null && $results->total() > 0)
<x-layout :$head @class(['page-container', 'page-search', 'page-search-has-results' => $hasResults])>
    <x-slot:skiplinks>
        @if ($hasResults)
            <a class="skip-link" href="#search-results">{{ __('plugins.themes.eidos.skip.searchResults') }}</a>
        @endif
        <a class="skip-link" href="#search-form">{{ __('plugins.themes.eidos.skip.searchForm') }}</a>
    </x-slot>

    <div class="page-search-header">
        <h1 class="page-search-header-title">{{ __('common.search') }}</h1>
        @if ($results === null)
            <div class="page-search-header-desc">
                <x-html :value="__($isSite ? 'plugins.themes.eidos.search.description.site' : 'plugins.themes.eidos.search.description', ['url' => e($browseUrl)])" />
            </div>
        @elseif ($hasResults)
            <div class="page-search-header-results-count">
                {{ $results->total() === 1 ? __('search.searchResults.foundSingle') : __('plugins.themes.eidos.search.countResults', ['number' => Illuminate\Support\Number::format($results->total(), locale: app()->getLocale())]) }}
            </div>
        @else
            <x-notice>
                <p>
                    @if ($form->text === '')
                        {{ __('search.noResults') }}
                    @else
                        <x-html :value="__('plugins.themes.eidos.search.noMatches', ['phrase' => e($form->text)])" />
                    @endif
                </p>
            </x-notice>
        @endif
    </div>

    @if ($hasResults)
        <section class="page-search-results" id="search-results" tabindex="-1" aria-labelledby="search-results-title">
            <h2 class="sr-only" id="search-results-title">{{ __('search.searchResults') }}</h2>
            <div class="page-search-results-header">
                <div class="page-search-showing">
                    <x-icons.list />
                    <span class="page-search-showing-text" role="alert">
                        <x-html :value="$form->text === ''
                            ? __('plugins.themes.eidos.search.showingAll', ['start' => $results->firstItem(), 'end' => $results->lastItem()])
                            : __('plugins.themes.eidos.search.showing', ['start' => $results->firstItem(), 'end' => $results->lastItem(), 'phrase' => e($form->text)])" />
                    </span>
                </div>
            </div>
            <x-slot-for name="search.results.before" :$form :$results />
            <ul class="page-search-results-list">
                @foreach ($results as $article)
                    <li>
                        <x-article-summary heading="h3" :$article :galleys="$galleys[$article->id]" :above="$isSite ? $article->submission->context->name : null" />
                    </li>
                @endforeach
            </ul>
            <x-pagination :paginator="$results" />
        </section>
    @endif

    <div class="page-search-form" id="search-form" tabindex="-1">
        @if ($results !== null)
            <h2 class="page-search-form-title">{{ __('plugins.themes.eidos.search.changeSearch') }}</h2>
        @endif
        <x-search-form :$form :action="$url" :$choices />
    </div>
</x-layout>
