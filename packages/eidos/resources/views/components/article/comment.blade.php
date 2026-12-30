@use('Pkp\Core\Enums\CommentStatus')
@use('Pkp\Core\Http\Requests\ReportCommentRequest')
@use('Pkp\Core\Localization\Dates')
@props(['comment', 'version', 'url', 'formUrl'])
@php
    $writer = $comment->user;
    $canReport = auth()->user()?->can('report', $comment) ?? false;
    $reportErrors = $errors->getBag(ReportCommentRequest::bagOf($comment->id));
    $address = "$url?section=comments#comment-$comment->id";
@endphp

<article class="comment" id="comment-{{ $comment->id }}" aria-label="{{ $writer->name() }}">
    <header class="comment-header">
        <div class="comment-author">
            <div class="comment-author-name">
                {{ $writer->name() }}
                @if ($writer->orcid)
                    <x-orcid-link class="comment-author-orcid" :name="$writer->name()" :orcid="$writer->orcid" :is-verified="$writer->is_orcid_verified" />
                @endif
            </div>
            @if (! $writer->affiliation->isEmpty())
                <div class="comment-author-affiliation">{{ $writer->affiliation }}</div>
            @endif
        </div>
        <div class="comment-header-actions">
            <x-date class="comment-date" :value="$comment->created_at" />
            <x-dropdown trigger-class="comment-menu-trigger" class="comment-menu" :open="$reportErrors->isNotEmpty()">
                <x-slot:trigger>
                    <x-icons.dots />
                    <span class="sr-only">{{ __('common.moreActions') }}</span>
                </x-slot>
                <ul>
                    <li><a class="comment-menu-item" href="{{ $address }}" data-copy="{{ $address }}">
                        <x-icons.copy />
                        {{ __('userComment.copyLink') }}
                        <span class="copied" role="status" hidden>{{ __('common.copied') }}</span>
                    </a></li>
                    {{-- Moderators delete those of others from their list, where they see the reports. --}}
                    @if ($comment->user_id === auth()->id() && auth()->user()->can('delete', $comment))
                        <li>
                            <details>
                                <summary class="comment-menu-item">{{ __('userComment.deleteComment') }}</summary>
                                <form class="comment-menu-form" method="post" action="{{ $formUrl }}/{{ $comment->id }}">
                                    @csrf
                                    @method('delete')
                                    <p>{{ __('userComment.deleteCommentConfirmation') }}</p>
                                    <button class="comment-submit" type="submit">{{ __('userComment.deleteComment') }}</button>
                                </form>
                            </details>
                        </li>
                    @endif
                    @if ($canReport)
                        <li>
                            @if ($comment->reports->isNotEmpty())
                                <p class="comment-menu-form">{{ __('userComment.alreadyReported') }}</p>
                            @else
                                <details @if ($reportErrors->isNotEmpty()) open @endif>
                                    <summary class="comment-menu-item">{{ __('userComment.reportComment') }}</summary>
                                    <form class="comment-menu-form" method="post" action="{{ $formUrl }}/{{ $comment->id }}/report">
                                        @csrf
                                        <label class="comment-label" for="report-{{ $comment->id }}">{{ __('userComment.report.reason') }}</label>
                                        <textarea class="comment-textarea" id="report-{{ $comment->id }}" name="note" rows="4" maxlength="2000" required @if ($reportErrors->isNotEmpty()) aria-invalid="true" aria-describedby="report-{{ $comment->id }}-error" @endif>{{ $reportErrors->isNotEmpty() ? old('note') : '' }}</textarea>
                                        @if ($reportErrors->isNotEmpty())
                                            <p class="comment-error" id="report-{{ $comment->id }}-error">{{ $reportErrors->first() }}</p>
                                        @endif
                                        <button class="comment-submit" type="submit">{{ __('userComment.sendReport') }}</button>
                                    </form>
                                </details>
                            @endif
                        </li>
                    @endif
                </ul>
                <p class="comment-menu-text">
                    <x-html :value="__('userComment.commentedOn', [
                        'dateTime' => $comment->created_at->locale(app()->getLocale())->isoFormat('LLL'),
                        'versionUrl' => $version->url(),
                        'versionLabel' => $version->versionName(),
                    ])" />
                </p>
            </x-dropdown>
        </div>
    </header>
    @if ($comment->status() !== CommentStatus::Approved)
        <p class="comment-pending">{{ $comment->status() === CommentStatus::Waiting ? __('userComment.awaitingApprovalNotice') : __('plugins.themes.eidos.article.comment.hidden') }}</p>
    @endif
    <div class="comment-message" dir="auto"><x-html :value="$comment->comment_text" /></div>
</article>
