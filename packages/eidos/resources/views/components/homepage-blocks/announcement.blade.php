<x-homepage-block name="announcement">
    <x-notice>
        <x-announcement-summary :$announcement heading="h2" />
    </x-notice>
    @if ($more->isNotEmpty())
        <ul class="homepage-announcement-more">
            @foreach ($more as $older)
                <li><a class="link" href="{{ $older->url() }}"><x-text :value="$older->title" /></a> <x-announcement-date :announcement="$older" /></li>
            @endforeach
        </ul>
    @endif
</x-homepage-block>
