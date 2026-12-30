{{-- The comments of one version. Only the latest can get new ones, and it is open at first. --}}
@props([
    /** @var App\Queries\VersionComments */
    'of',
    'isLatest',
    'formUrl',
    'canComment',
])
@php
    $id = "comments-of-{$of->version->id}";
    $state = $isLatest ? 'open' : 'closed';
@endphp

<div class="PkpAccordionItem PkpComments__version" data-state="{{ $state }}">
    <h3 class="PkpAccordionHeader" data-state="{{ $state }}">
        <button type="button" class="PkpAccordionHeader__trigger" id="{{ $id }}-title" aria-controls="{{ $id }}" aria-expanded="{{ $isLatest ? 'true' : 'false' }}">
            <span class="PkpAccordionHeader__content">
                <span class="PkpComments__versionHeaderLabel">{{ __('userComment.versionWithCount', ['versionLabel' => $of->version->versionName(), 'versionCommentsCount' => $of->total]) }}</span>
            </span>
            <span class="PkpAccordionHeader__indicator"><x-icons.chevron-down /></span>
        </button>
    </h3>
    <div class="PkpAccordionContent PkpComments__content" id="{{ $id }}" role="region" aria-labelledby="{{ $id }}-title" @if (! $isLatest) hidden @endif>
        @if (! $isLatest)
            <div class="PkpCommentsNotificationNotLatest"><x-icons.error /> {{ __('userComment.discussionClosed') }}</div>
        @elseif ($canComment)
            <x-comments.new :action="$formUrl" />
        @elseif (auth()->guest())
            <x-comments.login class="PkpCommentsLogInto" />
        @endif
        <div class="PkpComments__messages">
            @foreach ($of->comments as $comment)
                <x-comments.comment :$comment :$formUrl />
            @endforeach
        </div>
        @if ($of->moreUrl)
            <a class="PkpButton PkpCommentsShowMore" href="{{ $of->moreUrl }}#public-comments">{{ __('userComment.showMore', ['count' => $of->total - $of->comments->count()]) }}</a>
        @endif
    </div>
</div>
