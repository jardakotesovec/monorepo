@props([
    /** @var App\Models\Issue */
    'issue',
    /** @var array{url: string, altText: string|null}|null */
    'cover' => null,
])
@php
    $title = $issue->show_title && ! $issue->title->isEmpty() ? $issue->title : null;
    $number = trim($issue->volumeAndNumber().($issue->show_year ? " ($issue->year)" : ''));
@endphp

<div class="obj_issue_summary">
    @if ($cover)
        <a class="cover" href="{{ $issue->url() }}"><img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] ?: $issue->identification() }}"></a>
    @endif
    <h2>
        <a class="title" href="{{ $issue->url() }}">{{ $title ?? ($number ?: $issue->identification()) }}</a>
        @if ($title && $number !== '')
            <div class="series">{{ $number }}</div>
        @endif
    </h2>
    <div class="description"><x-html :value="$issue->description" /></div>
</div>
