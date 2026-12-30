@props([
    /** @var Pkp\Core\Models\Announcement with its context */
    'announcement',
    'heading' => 'h2',
    /** @var array{url: string, altText: string|null}|null */
    'image' => null,
])

<article @class(['obj_announcement_summary', 'obj_announcement_summary_has_image' => $image])>
    @if ($image)
        <img class="obj_announcement_summary_image" src="{{ $image['url'] }}" alt="{{ $image['altText'] }}">
    @endif
    <div class="obj_announcement_summary_details">
        <{{ $heading }}><a href="{{ $announcement->url() }}"><x-text :value="$announcement->title" /></a></{{ $heading }}>
        <div class="date">
            <x-date :value="$announcement->date_posted" short />
        </div>
        <div class="summary">
            <x-html :value="$announcement->description_short" />
            <a href="{{ $announcement->url() }}" class="read_more">
                <span aria-hidden="true">{{ __('common.readMore') }}</span>
                <span class="pkp_screen_reader">{{ __('common.readMoreWithTitle', ['title' => $announcement->title]) }}</span>
            </a>
        </div>
    </div>
</article>
