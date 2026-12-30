@use('Pkp\Core\Routing\Page')
@props([
    /** @var Illuminate\Pagination\LengthAwarePaginator<int, Pkp\Core\Models\UserComment> the current version first */
    'comments',
    'article',
    'canComment',
])
@php
    $current = $article->submission->currentPublication;
    $url = $current->url();
    $byVersion = $comments->getCollection()->groupBy('publication_id');
    $formUrl = str_replace('/article/view/', '/article/comment/', $url);
@endphp

<div class="article-tab-comments comments">
    @if ($comments->currentPage() === 1)
        @if (! $byVersion->has($current->id))
            <p class="comments-none">{{ $byVersion->isEmpty() ? __('userComment.noComments') : __('userComment.noCommentsLatestVersion') }}</p>
        @endif
    @endif

    @foreach ($byVersion as $ofVersion)
        @php($version = $ofVersion->first()->publication)
        @if (! $version->is($current))
            <div class="comments-version">
                <h3 class="comments-version-title">{{ $version->versionName() }}</h3>
                <p class="comments-version-desc">{{ __('userComment.previousVersion.desc') }}</p>
            </div>
        @endif
        @foreach ($ofVersion as $comment)
            <x-article.comment :$comment :$version :$url :$formUrl />
        @endforeach
    @endforeach

    <x-pagination :paginator="$comments" />

    <div class="comment-add" id="add-comment">
        <h3 class="comment-add-title">{{ $canComment ? __('userComment.addComment') : __('userComment.addCommentPrompt') }}</h3>
        <p>{{ __('userComment.addComment.desc') }}</p>
        @if ($canComment)
            <form method="post" action="{{ $formUrl }}">
                @csrf
                <label class="comment-label" for="comment-text">{{ __('userComment.addComment.prompt') }}</label>
                <textarea class="comment-textarea" id="comment-text" name="text" rows="6" maxlength="10000" required @error('text') aria-invalid="true" aria-describedby="comment-text-error" @enderror>{{ old('text') }}</textarea>
                @error('text')
                    <p class="comment-error" id="comment-text-error">{{ $message }}</p>
                @enderror
                <button class="comment-submit" type="submit">{{ __('userComment.addComment.submit') }}</button>
            </form>
        @else
            @guest
                <a class="comment-submit" href="{{ Page::here('login', ['source' => parse_url($url, PHP_URL_PATH).'?section=comments#add-comment']) }}">{{ __('userComment.login') }}</a>
            @endguest
        @endif
    </div>
</div>
