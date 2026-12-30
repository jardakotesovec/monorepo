<div class="highlights">
    <h2 class="pkp_screen_reader">{{ __('common.highlights') }}</h2>
    <div class="swiper">
        <ol class="swiper-wrapper">
            @foreach ($highlights as $highlight)
                @php($image = $images[$highlight->id])
                <li @class(['swiper-slide', '-has-image' => $image])>
                    @if ($image)
                        <img class="swiper-slide-image" src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
                    @endif
                    <div class="swiper-slide-content">
                        <h3 class="swiper-slide-title"><x-title :value="$highlight->title" /></h3>
                        <div class="swiper-slide-desc"><x-html :value="$highlight->description" /></div>
                        @if (filled($highlight->url))
                            <a class="swiper-slide-button pkp_button" href="{{ $highlight->url }}"><x-title :value="$highlight->url_text" /></a>
                        @endif
                    </div>
                </li>
            @endforeach
        </ol>
        <div class="swiper-pagination"></div>
        <button class="swiper-button-prev" type="button" aria-label="{{ __('plugins.themes.default.prevSlide') }}"></button>
        <button class="swiper-button-next" type="button" aria-label="{{ __('plugins.themes.default.nextSlide') }}"></button>
    </div>
</div>
@push('styles')
    @vite('packages/default-theme/resources/js/highlights.js', 'build-site')
@endpush
