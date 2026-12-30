{{-- Otherwise the header shows the picture. --}}
@php($image = $image && $theme->option('homepage_image_position') === 'none' ? $image : null)
@if ($image || $menu !== [] || ! $text->isEmpty())
<x-homepage-block name="about" :class="$image ? 'homepage-block-about-has-image' : ''">
    @if ($image)
        <div class="homepage-block-about-image-wrapper">
            <img class="homepage-block-about-image" src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
        </div>
    @endif
    <div class="homepage-block-about-content">
        @if (! $text->isEmpty())
            <h2 class="sr-only">{{ __('about.aboutContext') }}</h2>
            <div class="homepage-block-about-desc html-text"><x-html :value="$text" trusted /></div>
        @endif
        <x-menu :items="$menu" />
    </div>
</x-homepage-block>
@endif
