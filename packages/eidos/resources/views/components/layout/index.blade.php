{{--
The layout of most pages: header, content, footer. The content is inside of <main>.

<x-layout :head="$head" class="page-container page-issue">
    <h1>…</h1>
</x-layout>
--}}
@use('Pkp\Core\Localization\Languages')
@props([
    /** @var Pkp\Core\Website\Head */
    'head',
    /** More links to parts of the page, for users of the keyboard */
    'skiplinks' => null,
])
<!DOCTYPE html>
<html lang="{{ Languages::toBcp47(app()->getLocale()) }}" dir="{{ Languages::isRightToLeft(app()->getLocale()) ? 'rtl' : 'ltr' }}">
<head>
    <x-layout.head :$head>@vite('packages/eidos/resources/js/main.js', 'build-site')</x-layout.head>
</head>
<body class="site-width-{{ $theme->option('site_width') }}">
    <x-header.skip-links>{{ $skiplinks }}</x-header.skip-links>
    <x-header.mobile />
    <x-header.desktop />
    <x-messages />

    <main id="skip-to-main" tabindex="-1" {{ $attributes }}>
        {{ $slot }}
    </main>

    <x-footer />
</body>
</html>
