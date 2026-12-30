<x-layout :$head>
    <div class="page page_catalog_new_releases">
        <x-breadcrumbs class="cmp_breadcrumbs_catalog" :current="$title" />
        <h1>{{ $title }}</h1>
        <div class="monograph_count">{{ __('catalog.browseTitles', ['numTitles' => $books->count()]) }}</div>
        @if ($books->isEmpty())
            <p>{{ __('catalog.noTitlesNew') }}</p>
        @else
            <x-book-list :$books :$covers />
        @endif
    </div>
</x-layout>
