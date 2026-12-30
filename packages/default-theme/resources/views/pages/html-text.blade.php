<x-layout.galley :$head :$title :work-title="$workTitle ?? null" :$backUrl :$notice>
    <iframe src="{{ $fileUrl }}" title="{{ $head->title }}" allow="fullscreen"></iframe>
</x-layout.galley>
