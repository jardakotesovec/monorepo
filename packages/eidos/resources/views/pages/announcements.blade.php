<x-layout.basic :$head :title="__('announcement.announcements')">
    @if ($introduction && ! $introduction->isEmpty())
        <x-slot:subtitle><div class="html-text"><x-html :value="$introduction" trusted /></div></x-slot>
    @endif
    <x-edit-link to="announcements" :name="__('announcement.announcements')" ability="manageAnnouncements" />
    @if ($announcements->isEmpty())
        <x-notice>{{ __('announcement.noneExist') }}</x-notice>
    @else
        <ul class="page-announcements-list">
            @foreach ($announcements as $announcement)
                <li><x-announcement-summary :$announcement heading="h2" /></li>
            @endforeach
        </ul>
        <div class="page-announcements-pagination"><x-pagination :paginator="$announcements" :$url /></div>
    @endif
</x-layout.basic>
