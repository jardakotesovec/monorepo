<x-layout :$head>
    <div class="page page_announcement">
        <x-breadcrumbs class="cmp_breadcrumbs_announcement" :current="$announcement->title" :parents="[$listUrl => __('announcement.announcements')]" />
        <article class="obj_announcement_full">
            <h1><x-text :value="$announcement->title" /></h1>
            <div class="date">
                <x-date :value="$announcement->date_posted" short />
            </div>
            @if ($image)
                <img class="obj_announcement_full_image" src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
            @endif
            <div class="description">
                <x-html :value="$announcement->description->isEmpty() ? $announcement->description_short : $announcement->description" />
            </div>
        </article>
    </div>
</x-layout>
