{{-- One comment, with what its reader can do: delete the own one, report that of another. --}}
@use('Pkp\Core\Enums\CommentStatus')
@use('Pkp\Core\Localization\Dates')
@props(['comment', 'formUrl'])
@php
    $user = $comment->user;
    $isOwn = $comment->user_id === auth()->id();
    $affiliation = $user->affiliation->best();
@endphp

<article class="PkpComments__message" id="comment-{{ $comment->id }}">
    @if ($isOwn && $comment->status() !== CommentStatus::Approved)
        <div class="PkpCommentsNotificationMessageNeedsApproval"><x-icons.help /> {{ $comment->status() === CommentStatus::Waiting ? __('userComment.awaitingApprovalNotice') : __('userComment.hiddenNotice') }}</div>
    @endif
    <div class="PkpComments__messageHeader">
        <time class="PkpComments__messageDate" datetime="{{ $comment->created_at->toJSON() }}">{{ Dates::shortWithTime($comment->created_at, $comment->context) }}</time>
        @auth
            <x-comments.menu :label="__('common.moreActions')">
                @if ($isOwn)
                    <button type="button" role="menuitem" class="PkpDropdownMenu__item" data-opens="delete-{{ $comment->id }}">{{ __('userComment.deleteComment') }}</button>
                @else
                    <button type="button" role="menuitem" class="PkpDropdownMenu__item" data-opens="report-{{ $comment->id }}">{{ __('userComment.report') }}</button>
                @endif
            </x-comments.menu>
        @endauth
    </div>
    <div class="PkpComments__messageBody"><x-html :value="$comment->comment_text" /></div>
    <footer class="PkpComments__messageAuthor">
        <span class="PkpComments__authorName">
            <span>{{ $user->name() }}</span>
            @if ($user->orcid)
                <a class="PkpComments__authorOrcid" href="{{ $user->orcid }}" target="_blank" rel="noopener" aria-label="ORCID iD">
                    @if ($user->is_orcid_verified)
                        <x-icons.orcid />
                    @else
                        <x-icons.orcid-unauthenticated />
                    @endif
                </a>
            @endif
        </span>
        @if (filled($affiliation))
            <span class="PkpComments__authorAffiliation">{{ $affiliation }}</span>
        @endif
    </footer>

    @if ($isOwn)
        <x-comments.delete :$comment :action="$formUrl.'/'.$comment->id" />
    @elseif (auth()->check())
        <x-comments.report :$comment :action="$formUrl.'/'.$comment->id.'/report'" />
    @endif
</article>
