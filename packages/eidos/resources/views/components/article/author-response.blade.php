@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Support\CurrentContext')
@props(['response'])
@php($date = Dates::long($response->created_at, app(CurrentContext::class)->get()))

<x-article.review-item
    class="peer-reviews-item-author-response"
    :title="__('submission.reviewRound.authorResponse')"
    :subtitle="$response->contributors->isEmpty() ? $date : __('plugins.themes.eidos.onDate', [
        'name' => $response->contributors->map(fn ($contributor) => $contributor->name())->implode(__('common.commaListSeparator')),
        'date' => $date,
    ])"
    :open-label="__('openReview.readResponse')"
    :close-label="__('openReview.hideResponse')"
>
    <x-date class="peer-review-content-date" :value="$response->created_at" />
    @if ($response->contributors->isNotEmpty())
        <ul class="peer-review-content-authors">
            @foreach ($response->contributors as $contributor)
                <li class="peer-review-content-author-name">
                    {{ $contributor->name() }}
                    @if ($contributor->orcid)
                        <x-orcid-link class="peer-review-content-author-orcid" :name="$contributor->name()" :orcid="$contributor->orcid" :is-verified="$contributor->is_orcid_verified" />
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
    <div class="peer-review-content-response-text"><x-html :value="$response->text" /></div>
</x-article.review-item>
