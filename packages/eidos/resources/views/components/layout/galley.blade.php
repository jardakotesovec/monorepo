{{--
A full text fills the window, with a line above it that leads back.

<x-layout.galley :head="$head" :title="$publication->fullTitle()" :back-url="$publication->url()" :download-url="…" :notice="…">
    <iframe class="…" …></iframe>
</x-layout.galley>
--}}
@use('Pkp\Core\Localization\Languages')
@props([
    'head',
    /** Of the article or issue, may have simple markup */
    'title',
    'backUrl',
    'downloadUrl' => null,
    /** E.g. that there is a newer version, may have simple markup */
    'notice' => null,
])
<!DOCTYPE html>
<html lang="{{ Languages::toBcp47(app()->getLocale()) }}" dir="{{ Languages::isRightToLeft(app()->getLocale()) ? 'rtl' : 'ltr' }}">
<head>
    <x-layout.head :$head>@vite('packages/eidos/resources/js/main.js', 'build-site')</x-layout.head>
</head>
<body {{ $attributes->class(["site-width-{$theme->option('site_width')}", 'page-galley', 'page-galley-has-notice' => $notice !== null]) }}>
    <header class="page-galley-header">
        <a class="page-galley-backlink" href="{{ $backUrl }}">
            <x-icons.arrow-right />
            <span class="sr-only">{{ __('plugins.themes.eidos.backToTitle', ['title' => Pkp\Core\Support\Html::text($title)]) }}</span>
        </a>
        <h1 class="page-galley-backlink-text"><bdi><x-title :value="$title" /></bdi></h1>
        @if ($downloadUrl)
            <a class="page-galley-download" href="{{ $downloadUrl }}">
                <x-icons.download />
                <span class="page-galley-download-text">{{ __('common.download') }}</span>
            </a>
        @endif
    </header>

    @if ($notice)
        <div class="page-galley-notice" role="status"><x-html :value="(string) $notice" /></div>
    @endif

    <main id="skip-to-main">
        {{ $slot }}
    </main>
    <x-slot-for name="viewer.footer" />
</body>
</html>
