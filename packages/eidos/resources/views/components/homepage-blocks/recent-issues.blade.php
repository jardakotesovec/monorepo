<x-homepage-block name="recent-issues">
    <h2 class="homepage-block-recent-issues-title">{{ __('issues.recentIssues') }}</h2>
    <x-carousel :label="__('issues.recentIssues')">
        @foreach ($issues as $issue)
            @php($cover = $covers[$issue->id])
            <li class="carousel-slide">
                <a class="homepage-block-recent-issues-link" href="{{ $issue->url() }}">
                    @if ($cover)
                        <img class="homepage-block-recent-issues-cover" src="{{ $cover['url'] }}" alt="" loading="lazy">
                    @else
                        <x-cover-placeholder />
                    @endif
                    <h3 class="sr-only">{{ $issue->identification() }}{{ $showJournal ? ", {$issue->context->name}" : '' }}</h3>
                </a>
            </li>
        @endforeach
    </x-carousel>
</x-homepage-block>
