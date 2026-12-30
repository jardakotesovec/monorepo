{{-- What the book trade has to know about one format. DOIs and other identifiers lead to it, see App\Identifiers\KindsOfPresses. --}}
@props([
    /** @var array{format: App\Models\PublicationFormat, codes: list, dates: list, identifiers: list, dimensions: string} of App\Website\FormatDetails */
    'details',
    /** The book has other formats too */
    'isNamed',
])
@php(['format' => $format, 'codes' => $codes, 'dates' => $dates, 'identifiers' => $identifiers, 'dimensions' => $dimensions] = $details)

<div class="item publication_format" id="format-{{ $format->id }}">
    @if ($isNamed)
        <h2 class="pkp_screen_reader">{{ __('monograph.publicationFormatDetails', ['format' => $format->name]) }}</h2>
        <div class="sub_item item_heading format">
            <div class="label">{{ $format->name }}</div>
        </div>
    @else
        <h2 class="pkp_screen_reader">{{ __('monograph.miscellaneousDetails') }}</h2>
    @endif
    @foreach ($codes as $code)
        <div class="sub_item identification_code">
            <h3 class="label">{{ $code['label'] }}</h3>
            <div class="value">{{ $code['value'] }}</div>
        </div>
    @endforeach
    @foreach ($dates as $date)
        <div class="sub_item date">
            <h3 class="label">{{ $date['label'] }}</h3>
            <div class="value">
                {{ $date['value'] }}
                @if ($date['isHijri'])
                    <div class="hijri">{{ __('common.dateHijri') }}</div>
                @endif
            </div>
        </div>
    @endforeach
    @foreach ($identifiers as $identifier)
        <div class="sub_item pubid">
            <h2 class="label">{{ $identifier->title }}</h2>
            <div class="value">
                @if ($identifier->url)
                    <a href="{{ $identifier->url }}">{{ $identifier->value }}</a>
                @else
                    {{ $identifier->value }}
                @endif
            </div>
        </div>
    @endforeach
    @if ($format->doi)
        <div class="sub_item pubid">
            <h2 class="label">{{ __('doi.readerDisplayName') }}</h2>
            <div class="value"><a href="{{ $format->doi->url() }}">{{ $format->doi->url() }}</a></div>
        </div>
    @endif
    @if ($dimensions !== '')
        <div class="sub_item dimensions">
            <h2 class="label">{{ __('monograph.publicationFormat.productDimensions') }}</h2>
            <div class="value">{{ $dimensions }}</div>
        </div>
    @endif
</div>
