{{-- Browsers keep files of plugins for a year, so the version of PDF.js is in the address. --}}
<x-layout.galley :$head :$title :work-title="$workTitle ?? null" :$backUrl :$downloadUrl :$notice>
    <iframe src="{{ route('pluginFile', ['name' => 'pdf-viewer', 'path' => 'pdfjs-6.4.299/web/viewer.html', 'file' => $fileUrl]) }}" title="{{ $head->title }}" allow="fullscreen" style="min-height: 500px;"></iframe>
    <noscript><a href="{{ $fileUrl }}">{{ __('common.downloadPdf') }}</a></noscript>
</x-layout.galley>
