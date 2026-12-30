{{-- What the context is about, if the managers want it on the home page. --}}
@props([
    /** @var Pkp\Core\Models\Context */
    'context',
    /** Of the theme */
    'option',
])

@if ($theme->option($option))
    {{-- As in 3.6 the first of these links, wherever the text stands. --}}
    @prepend('skip-links')
        <a href="#homepageAbout">{{ __('navigation.skip.about') }}</a>
    @endprepend
    <section class="homepage_about">
        <a id="homepageAbout"></a>
        <h2>{{ __('about.aboutContext') }}</h2>
        <x-html :value="$context->description" trusted />
    </section>
@endif
