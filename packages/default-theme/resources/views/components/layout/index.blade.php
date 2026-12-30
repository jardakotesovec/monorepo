{{--
The layout of most pages: header, content, sidebar, footer.

<x-layout :head="$head">
    <div class="page page_article">…</div>
</x-layout>
--}}
@use('DefaultTheme\RequestedPage')
@use('Pkp\Core\Localization\Languages')
@props([
    /** @var Pkp\Core\Website\Head */
    'head',
    /** The address can have a key: plugins that tell others which pages are read do not get this one */
    'isSecret' => false,
])
<!DOCTYPE html>
<html lang="{{ Languages::toBcp47(app()->getLocale()) }}">
<head>
    <x-layout.head :$head><x-layout.assets :frame="$frame" />@stack('styles')</x-layout.head>
</head>
<body @class([RequestedPage::of(request())->bodyClass(), 'has_site_logo' => $frame->logo]) dir="{{ Languages::isRightToLeft(app()->getLocale()) ? 'rtl' : 'ltr' }}">
    <div class="pkp_structure_page">
        <x-header />

        <div @class(['pkp_structure_content', 'has_sidebar' => $frame->sidebar !== []])>
            <div role="main" {{ $attributes->class('pkp_structure_main') }}>
                <a id="pkp_content_main"></a>
                <x-messages />
                {{ $slot }}
            </div>

            @if ($frame->sidebar !== [])
                <div class="pkp_structure_sidebar left" role="complementary">
                    @foreach ($frame->sidebar as $block)
                        <x-shown-block :$block />
                    @endforeach
                </div>
            @endif
        </div>

        <x-footer />
    </div>
    @unless ($isSecret)
        <x-slot-for name="site.footer" />
    @endunless
</body>
</html>
