<x-layout.basic :$head :$title class="page_catalog">
    <div class="monograph_count">{{ __('catalog.browseTitles', ['numTitles' => $books->total()]) }}</div>
    @if ($theme->option('show_catalog_series_listing') && $series->count() > 1)
        <nav class="pkp_series_nav_menu" aria-label="{{ __('series.series') }}">
            <h2>{{ __('semicolon', ['label' => __('series.series')]) }}</h2>
            <ul>
                @foreach ($series as $one)
                    <li class="series_{{ $one->id }}"><a href="{{ $one->url }}">{{ $one->title }}</a>@unless ($loop->last)<span aria-hidden="true">{{ __('common.commaListSeparator') }}</span>@endunless</li>
                @endforeach
            </ul>
        </nav>
    @endif
    @if ($books->isEmpty())
        <h2>{{ __('catalog.category.heading') }}</h2>
        <p>{{ __('catalog.noTitles') }}</p>
    @else
        <x-book-list :$books :$covers :$featured />
        <x-pagination :paginator="$books" :$url />
    @endif
</x-layout.basic>
