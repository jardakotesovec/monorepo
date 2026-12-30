<x-layout :$head>
    <div class="page page_catalog_series">
        <x-breadcrumbs class="cmp_breadcrumbs_catalog" :current="$title" />
        <h1>{{ $title }}</h1>
        <x-catalog-section :$title :$cover :$description :$books :$covers :$featured :$newReleases :$newReleaseCovers :$url>
            @if (filled($series->onlineIssn))
                <div class="onlineISSN">{{ __('catalog.manage.series.onlineIssn') }} {{ $series->onlineIssn }}</div>
            @endif
            @if (filled($series->printIssn))
                <div class="printISSN">{{ __('catalog.manage.series.printIssn') }} {{ $series->printIssn }}</div>
            @endif
        </x-catalog-section>
    </div>
</x-layout>
