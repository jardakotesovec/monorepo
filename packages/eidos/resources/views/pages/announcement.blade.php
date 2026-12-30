<x-layout.basic :$head :title="$announcement->title">
    <x-slot:subtitle><x-announcement-date :$announcement /></x-slot>
    @if ($image)
        <img class="page-announcement-image" src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
    @endif
    <div class="html-text">
        <x-html :value="$announcement->description->isEmpty() ? $announcement->description_short : $announcement->description" />
    </div>
    <p class="page-back"><a class="link" href="{{ $listUrl }}">{{ __('announcement.announcements') }}</a></p>
</x-layout.basic>
