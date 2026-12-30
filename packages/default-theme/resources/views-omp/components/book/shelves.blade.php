{{-- Where the book is in the catalog: its series and its categories. --}}
@props([
    /** @var App\Website\SeriesLink|null */
    'series',
    'categories',
])

@if ($series)
    <div class="item series">
        <div class="sub_item">
            <h2 class="label">{{ __('series.series') }}</h2>
            <div class="value"><a href="{{ $series->url }}">{{ $series->fullTitle }}</a></div>
        </div>
        @foreach (['onlineIssn' => $series->onlineIssn, 'printIssn' => $series->printIssn] as $kind => $issn)
            @if (filled($issn))
                <div class="sub_item">
                    <h3 class="label">{{ __("catalog.manage.series.$kind") }}</h3>
                    <div class="value">{{ $issn }}</div>
                </div>
            @endif
        @endforeach
    </div>
@endif
@if ($categories->isNotEmpty())
    <div class="item categories">
        <h2 class="label">{{ __('catalog.categories') }}</h2>
        <div class="value">
            <ul>
                @foreach ($categories as $category)
                    <li><a href="{{ $category->url() }}"><x-text :value="$category->title" /></a></li>
                @endforeach
            </ul>
        </div>
    </div>
@endif
