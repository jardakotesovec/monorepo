{{-- A public review. The name of the reviewer shows only if the review was an open one. --}}
@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Support\CurrentContext')
@props([
    'review',
    /** Instead of the reviewer and the date */
    'subtitle' => null,
])
@php
    $isNamed = ! $review->review_method->hidesReviewer();
    $name = $isNamed ? $review->reviewer->name() : __('submission.submit.contributorType.anonymous');
    $date = Dates::long($review->date_completed, app(CurrentContext::class)->get());
    $answers = $review->answersForAuthor();
@endphp

<x-article.review-item
    :title="$review->recommendation?->type?->label() ?? __('submission.logType.review')"
    :type="$review->recommendation?->type"
    :subtitle="$subtitle ?? __('plugins.themes.eidos.onDate', ['name' => $name, 'date' => $date])"
    :open-label="__('openReview.readReview')"
    :close-label="__('openReview.hideReview')"
    {{ $attributes }}
>
    <x-date class="peer-review-content-date" :value="$review->date_completed" />
    <div class="peer-review-content-author">
        <div class="peer-review-content-author-name">
            {{ $name }}
            @if ($isNamed && $review->reviewer->orcid)
                <x-orcid-link class="peer-review-content-author-orcid" :$name :orcid="$review->reviewer->orcid" :is-verified="$review->reviewer->is_orcid_verified" />
            @endif
        </div>
        @if ($isNamed && ! $review->reviewer->affiliation->isEmpty())
            <div class="peer-review-content-author-affiliation">{{ $review->reviewer->affiliation }}</div>
        @endif
    </div>
    @if ($review->doi)
        <div class="peer-review-content-doi"><x-html :value="__('openReview.citeDoi', ['doi' => $review->doi->url()])" /></div>
    @endif
    <div class="peer-review-content-comments">
        @foreach ($review->comments as $comment)
            <div class="peer-review-content-comment"><x-html :value="$comment->comments" /></div>
        @endforeach
        @if ($answers->isNotEmpty())
            <ul class="peer-review-content-questions">
                @foreach ($answers as $answer)
                    <li class="peer-review-content-question">
                        <h5 class="peer-review-content-question-text"><x-html :value="$answer->element->question" /></h5>
                        @if (is_string($answer->response_value))
                            <div class="peer-review-content-response"><x-html :value="$answer->response_value" /></div>
                        @else
                            @foreach ($answer->element->chosen($answer->response_value) as $option)
                                <p class="peer-review-content-response"><x-html :value="$option" inline /></p>
                            @endforeach
                        @endif
                    </li>
                @endforeach
            </ul>
        @elseif ($review->comments->isEmpty())
            <p class="peer-review-content-no-comments">{{ __('openReview.noCommentsAvailable') }}</p>
        @endif
        {{-- What somebody declares can tell who it is. --}}
        @if ($isNamed && $review->competing_interests_declared)
            <h5 class="peer-review-content-competing-interests-title">{{ __('reviewer.submission.competingInterests') }}</h5>
            <div class="peer-review-content-competing-interests-statement">
                @if (filled($review->competing_interests))
                    <x-html :value="$review->competing_interests" />
                @else
                    {{ __('reviewer.submission.competingInterests.declaredNone') }}
                @endif
            </div>
        @endif
    </div>
</x-article.review-item>
