{{-- Identifiers beside the DOI, such as URNs, of an article or an issue. --}}
@props(['identifiers', 'heading' => null])
@foreach ($identifiers as $identifier)
    <div class="metadata-block public-identifier metadata-block-id-{{ $identifier->name }}">
        @if ($heading)
            <{{ $heading }} class="metadata-block-title">{{ $identifier->title }}</{{ $heading }}>
        @else
            <strong>{{ __('semicolon', ['label' => $identifier->title]) }}</strong>
        @endif
        @if ($identifier->url)
            <a class="link" href="{{ $identifier->url }}">{{ $identifier->url }}</a>
        @else
            {{ $identifier->value }}
        @endif
    </div>
@endforeach
