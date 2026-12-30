@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Support\CurrentContext')
@props(['heading', 'record', 'url'])
@php($recommendations = $record->recommendations())
<x-metadata-blocks.default slug="peer-review" :$heading :title="__('manager.reviewerRecommendations')">
    @if ($recommendations !== [])
        <div class="metadata-block-count-icon"><x-icons.menubar-peer-review /></div>
        <ul class="metadata-block-peer-review-list">
            @foreach ($recommendations as ['type' => $type, 'count' => $count])
                <li class="metadata-block-peer-review-list-item">
                    <span class="metadata-block-peer-view-recommendation">
                        <span class="metadata-block-peer-review-recommendation-icon"><x-article.recommendation-icon :$type /></span>
                        <span class="metadata-block-peer-review-recommendation-label">{{ $type->label() }}</span>
                    </span>
                    <span class="metadata-block-peer-view-count">{{ $count }}</span>
                </li>
            @endforeach
        </ul>
    @endif
    <div class="metadata-block-peer-review-status">
        @if ($record->isComplete)
            {{ __('openReview.statusCompleted', ['date' => Dates::long($record->completionDate, app(CurrentContext::class)->get())]) }}
        @else
            {{ __('openReview.peerReviewNotComplete') }}
        @endif
        <x-html :value="__('openReview.peerReviewViewFull', ['url' => $url])" />
    </div>
</x-metadata-blocks.default>
