{{-- Identifiers beside the DOI, such as URNs: with a heading at an article, in a line of its own at an issue. --}}
@props(['identifiers', 'heading' => null])
@foreach ($identifiers as $identifier)
    @if ($heading)
        <section class="item pubid">
            <{{ $heading }} class="label">{{ $identifier->title }}</{{ $heading }}>
            <div class="value">
                @if ($identifier->url)
                    <a id="pub-id::{{ $identifier->name }}" href="{{ $identifier->url }}">{{ $identifier->url }}</a>
                @else
                    {{ $identifier->value }}
                @endif
            </div>
        </section>
    @else
        <div class="pub_id {{ $identifier->name }}">
            <span class="type">{{ __('semicolon', ['label' => $identifier->title]) }}</span>
            <span class="id">
                @if ($identifier->url)
                    <a href="{{ $identifier->url }}">{{ $identifier->url }}</a>
                @else
                    {{ $identifier->value }}
                @endif
            </span>
        </div>
    @endif
@endforeach
