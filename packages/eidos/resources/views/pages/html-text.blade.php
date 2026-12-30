<x-layout.galley :$head :$title :$backUrl :$notice class="page-galley-html">
    <iframe class="page-galley-iframe" src="{{ $fileUrl }}" title="{{ $head->title }}" allow="fullscreen"></iframe>
</x-layout.galley>
