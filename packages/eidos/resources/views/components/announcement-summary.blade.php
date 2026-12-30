@props([
    /** @var Pkp\Core\Models\Announcement with its journal and type */
    'announcement',
    'heading' => 'h2',
])

<article {{ $attributes->class('announcement-summary') }}>
    <a href="{{ $announcement->url() }}" class="announcement-summary-link">
        <{{ $heading }} class="announcement-summary-title"><x-text :value="$announcement->title" /></{{ $heading }}>
        <x-announcement-date :$announcement class="announcement-summary-date" />
    </a>
    @if (! $announcement->description_short->isEmpty())
        <div class="announcement-summary-desc"><x-html :value="$announcement->description_short" /></div>
    @endif
    <div class="announcement-summary-actions">
        <x-arrow-link :href="$announcement->url()" :aria-label="__('common.readMoreWithTitle', ['title' => $announcement->title])">
            {{ __('common.readMore') }}
        </x-arrow-link>
    </div>
</article>
