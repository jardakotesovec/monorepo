@push('skip-links')
    <a href="#homepageAnnouncements">{{ __('navigation.skip.announcements') }}</a>
@endpush
<section class="cmp_announcements highlight_first">
    <a id="homepageAnnouncements"></a>
    <h2>{{ __('announcement.announcements') }}</h2>
    <x-announcement.summary :$announcement :$image heading="h3" />
    <div class="more">
        @foreach ($more as $older)
            <article class="obj_announcement_summary">
                <h4><a href="{{ $older->url() }}"><x-text :value="$older->title" /></a></h4>
                <div class="date">
                    <x-date :value="$older->date_posted" short />
                </div>
            </article>
        @endforeach
    </div>
</section>
