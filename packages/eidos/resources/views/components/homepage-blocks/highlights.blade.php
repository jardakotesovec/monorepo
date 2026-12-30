<x-homepage-block name="highlights">
    <h2 class="sr-only">{{ __('common.highlights') }}</h2>
    <x-carousel :label="__('common.highlights')" :dots="count($highlights)">
        @foreach ($highlights as $highlight)
            @php($image = $images[$highlight->id])
            <li @class(['carousel-slide', 'highlight', 'highlight-with-image' => $image])>
                @if ($image)
                    <img class="highlight-image" src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
                @endif
                <div class="highlight-content">
                    <h3 class="highlight-title"><x-title :value="$highlight->title" /></h3>
                    @if (! $highlight->description->isEmpty())
                        <div class="highlight-desc html-text"><x-html :value="$highlight->description" /></div>
                    @endif
                    @if (filled($highlight->url))
                        <a class="highlight-button" href="{{ $highlight->url }}"><x-title :value="$highlight->url_text" /></a>
                    @endif
                </div>
            </li>
        @endforeach
    </x-carousel>
</x-homepage-block>
