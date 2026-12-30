{{-- An issue with cover and the beginning of its description. What to do with it goes into the slot. --}}
@props([
    /** @var App\Models\Issue */
    'issue',
    'heading' => 'h2',
    /** @var array{url: string, altText: string|null}|null */
    'cover' => null,
    /** Makes a link of the whole */
    'href' => null,
])

<div {{ $attributes->class('issue-summary') }}>
    <div class="issue-summary-cover">
        @if ($cover)
            <img class="issue-summary-cover-image" src="{{ $cover['url'] }}" alt="{{ $cover['altText'] }}">
        @else
            <x-cover-placeholder />
        @endif
    </div>
    <div class="issue-summary-inner">
        <{{ $heading }} class="issue-summary-header">
            @if ($href)
                <a class="issue-summary-link" href="{{ $href }}"><x-issue-identification :$issue prefix="issue-summary" /></a>
            @else
                <x-issue-identification :$issue prefix="issue-summary" />
            @endif
        </{{ $heading }}>
        @if (! $issue->description->isEmpty())
            <div class="issue-summary-description">{{ Pkp\Core\Support\Html::text($issue->description) }}</div>
        @endif
        @if ($slot->isNotEmpty())
            <div class="issue-summary-actions">{{ $slot }}</div>
        @endif
    </div>
</div>
