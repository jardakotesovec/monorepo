{{--
A full text fills the window, with a line above it that leads back.

<x-layout.galley :head="$head" :title="$publication->fullTitle()" :work-title="$publication->title->best()" :back-url="$publication->url()" :download-url="…" :notice="…">
    <iframe …></iframe>
</x-layout.galley>
--}}
@use('DefaultTheme\RequestedPage')
@use('Pkp\Core\Localization\Languages')
@props([
    'head',
    /** Of the book, or the name of the file. May have simple markup */
    'title',
    /** Of the book, for the link back */
    'workTitle',
    'backUrl',
    'downloadUrl' => null,
    /** E.g. that there is a newer version, may have simple markup */
    'notice' => null,
])
<!DOCTYPE html>
<html lang="{{ Languages::toBcp47(app()->getLocale()) }}">
<head>
    <x-layout.head :$head><x-layout.assets :frame="$frame" /></x-layout.head>
</head>
<body class="{{ RequestedPage::of(request())->bodyClass() }}" dir="{{ Languages::isRightToLeft(app()->getLocale()) ? 'rtl' : 'ltr' }}">
    <header class="header_viewable_file">
        <a href="{{ $backUrl }}" class="return"><span class="pkp_screen_reader">{{ __('catalog.viewableFile.return', ['monographTitle' => Pkp\Core\Support\Html::text($workTitle)]) }}</span></a>
        <a href="{{ $backUrl }}" class="title"><x-title :value="$title" /></a>
        @if ($downloadUrl)
            <a href="{{ $downloadUrl }}" class="download" download>
                <span class="label">{{ __('common.download') }}</span>
                <span class="pkp_screen_reader">{{ __('common.downloadPdf') }}</span>
            </a>
        @endif
    </header>
    <main id="pdfCanvasContainer" @class(['viewable_file_frame', 'viewable_file_frame_with_notice' => $notice])>
        @if ($notice)
            <div class="viewable_file_frame_notice">
                <div class="viewable_file_frame_notice_message" role="alert"><x-html :value="(string) $notice" /></div>
            </div>
        @endif
        {{ $slot }}
    </main>
    <x-slot-for name="viewer.footer" />
</body>
</html>
