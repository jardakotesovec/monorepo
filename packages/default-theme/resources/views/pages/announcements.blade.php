<x-layout.basic :$head :title="__('announcement.announcements')" class="page_announcements">
    <x-edit-link to="announcements" :name="__('announcement.announcements')" ability="manageAnnouncements" />
    <x-html :value="$introduction" trusted />
    <ul class="cmp_announcements">
        @foreach ($announcements as $announcement)
            <li><x-announcement.summary :$announcement :image="$images[$announcement->id]" /></li>
        @endforeach
    </ul>
    <x-pagination :paginator="$announcements" :$url />
</x-layout.basic>
