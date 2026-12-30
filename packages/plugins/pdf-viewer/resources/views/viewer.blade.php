{{-- Browsers keep files of plugins for a year, so the version of PDF.js is in the address. --}}
<x-layout.galley :$head :$title :$backUrl :$downloadUrl :$notice class="page-galley-pdf">
    <iframe
        class="page-galley-iframe"
        src="{{ route('pluginFile', ['name' => 'pdf-viewer', 'path' => 'pdfjs-6.4.299/web/viewer.html', 'file' => $fileUrl]) }}"
        title="{{ $head->title }}"
        allow="fullscreen"
    ></iframe>
    <noscript>
        <div class="page-galley-notice"><a href="{{ $fileUrl }}">{{ __('common.downloadPdf') }}</a></div>
    </noscript>
</x-layout.galley>
