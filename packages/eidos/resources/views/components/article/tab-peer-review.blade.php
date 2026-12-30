@props([
    /** @var Pkp\Core\Review\PublicReviewRecord */
    'record',
    'byReviewer',
    'url',
])

<div class="article-tab-peer-review">
    @if ($record->rounds->isEmpty())
        <div class="article-tab-peer-review-not-available">
            <x-icons.reviews-not-available />
            {{ __('openReview.dataNotAvailable') }}
        </div>
    @else
        <div data-tabs="reviews">
            <nav class="article-tab-peer-review-tabs-header" aria-labelledby="review-tabs-sort-by">
                <span id="review-tabs-sort-by" class="article-tab-peer-review-tabs-label">{{ __('openReview.sortBy') }}</span>
                <a class="article-tab-peer-review-tabs-button" href="{{ $url }}?section=peer-review&amp;reviews=round" data-tab="round" @if (! $byReviewer) aria-current="true" @endif>{{ __('openReview.sortByReviewRound') }}</a>
                <a class="article-tab-peer-review-tabs-button" href="{{ $url }}?section=peer-review&amp;reviews=reviewer" data-tab="reviewer" @if ($byReviewer) aria-current="true" @endif>{{ __('openReview.sortByReviewerName') }}</a>
            </nav>

            <div data-panel="round" @if ($byReviewer) hidden @endif>
                @foreach ($record->rounds->reverse() as $round)
                    <section class="peer-reviews" aria-labelledby="review-round-{{ $round->number }}">
                        <div class="peer-reviews-header">
                            <h3 class="peer-reviews-title" id="review-round-{{ $round->number }}">{{ __('openReview.roundNumber', ['number' => $round->number]) }}</h3>
                            <div class="peer-reviews-subtitle">{{ $round->version->versionName() }}</div>
                        </div>
                        <div class="peer-reviews-items">
                            @foreach ($round->reviews as $review)
                                <x-article.review :$review id="review-{{ $review->id }}" />
                            @endforeach
                            @if ($round->response)
                                <x-article.author-response :response="$round->response" />
                            @endif
                        </div>
                    </section>
                @endforeach
            </div>

            <div data-panel="reviewer" @if (! $byReviewer) hidden @endif>
                @foreach ($record->byReviewer() as $entries)
                    @php
                        $review = $entries[0]['review'];
                        $isNamed = ! $review->review_method->hidesReviewer();
                    @endphp
                    <section class="peer-reviews" aria-labelledby="reviewer-{{ $loop->index }}">
                        <div class="peer-reviews-header">
                            <h3 class="peer-reviews-title" id="reviewer-{{ $loop->index }}">{{ $isNamed ? $review->reviewer->name() : __('submission.submit.contributorType.anonymous') }}</h3>
                            @if ($isNamed && ! $review->reviewer->affiliation->isEmpty())
                                <div class="peer-reviews-subtitle">{{ $review->reviewer->affiliation }}</div>
                            @endif
                        </div>
                        <div class="peer-reviews-items">
                            @foreach ($entries as $entry)
                                <x-article.review :review="$entry['review']" :subtitle="__('openReview.roundNumber', ['number' => $entry['round']->number])" />
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        </div>
    @endif
</div>
