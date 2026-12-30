{{--
A full text fills the window, with a line above it that leads back.

<x-layout.galley :head="$head" :title="$publication->fullTitle()" :back-url="$publication->url()" :download-url="…" :notice="…">
    <iframe …></iframe>
</x-layout.galley>
--}}
@use('DefaultTheme\RequestedPage')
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
@php($page = RequestedPage::of(request()))
<!DOCTYPE html>
<html lang="{{ Languages::toBcp47(app()->getLocale()) }}">
<head>
    <x-layout.head :$head><x-layout.assets :frame="$frame" /></x-layout.head>
</head>
<body class="{{ $page->bodyClass() }}" dir="{{ Languages::isRightToLeft(app()->getLocale()) ? 'rtl' : 'ltr' }}">
    <header class="header_view">
        <a href="{{ $backUrl }}" class="return"><span class="pkp_screen_reader">{{ __($page->page === 'issue' ? 'issue.return' : 'article.return') }}</span></a>
        <a href="{{ $backUrl }}" class="title"><x-title :value="$title" /></a>
        @if ($downloadUrl)
            <a href="{{ $downloadUrl }}" class="download" download>
                <span class="label">{{ __('common.download') }}</span>
                <span class="pkp_screen_reader">{{ __('common.downloadPdf') }}</span>
            </a>
        @endif
    </header>
    <main id="pdfCanvasContainer" @class(['galley_view', 'galley_view_with_notice' => $notice])>
        @if ($notice)
            <div class="galley_view_notice">
                <div class="galley_view_notice_message" role="alert"><x-html :value="(string) $notice" /></div>
            </div>
        @endif
        {{ $slot }}
    </main>
    <x-slot-for name="viewer.footer" />
</body>
</html>
