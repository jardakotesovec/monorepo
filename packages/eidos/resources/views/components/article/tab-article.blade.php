@props([
    'article',
    /** @var Illuminate\Support\Collection<int, Pkp\Core\Models\Contributor> those about whom there is more than a name */
    'authors',
])
@php($publication = $article->publication)

<div class="article-sections">
    {{-- That something was retracted or corrected is said also if the editor wrote nothing about it. --}}
    @php($updateType = $publication->update_type === Pkp\Core\Enums\UpdateType::NewVersion ? null : $publication->update_type)
    @if ($updateType || ! $publication->summary_of_changes->isEmpty())
        <section class="article-section article-section-summary-of-changes">
            <h3 class="article-section-title" id="summary-of-changes">{{ $updateType ? __('semicolon', ['label' => __('submission.files.amendmentNotice')]).$updateType->label() : __('submission.files.amendmentNotice') }}</h3>
            @if (! $publication->summary_of_changes->isEmpty())
                <div class="article-section-content"><x-html :value="$publication->summary_of_changes" /></div>
            @endif
        </section>
    @endif

    @if (! $publication->abstract->isEmpty())
        <section class="article-section article-section-abstract">
            <h3 class="article-section-title" id="abstract">{{ __('article.abstract') }}</h3>
            <div class="article-section-content"><x-html :value="$publication->abstract" /></div>
        </section>
    @endif

    @if (! $publication->plain_language_summary->isEmpty())
        <section class="article-section article-section-plain-language-summary">
            <h3 class="article-section-title" id="summary">{{ __('submission.plainLanguageSummary') }}</h3>
            <div class="article-section-content"><x-html :value="$publication->plain_language_summary" /></div>
        </section>
    @endif

    <x-slot-for name="work.main" :work="$article" />

    @if ($publication->citations->isNotEmpty())
        <section class="article-section article-section-references">
            <h3 class="article-section-title" id="references">{{ __('submission.citations') }}</h3>
            <x-reveal class="article-section-content" :lines="30" :label="__('plugins.themes.eidos.viewAllReferences')">
                <div dir="auto">
                    @foreach ($publication->citations as $citation)
                        <p>
                            <x-html :value="$citation->withLinks()" />
                            <x-slot-for name="work.reference" :$citation />
                        </p>
                    @endforeach
                </div>
            </x-reveal>
        </section>
    @endif

    @if ($publication->dataCitations->isNotEmpty())
        <section class="article-section article-section-references">
            <h3 class="article-section-title" id="data-citations">{{ __('submission.dataCitations') }}</h3>
            <div class="article-section-content" dir="auto">
                @foreach ($publication->dataCitations as $dataCitation)
                    <p><x-html :value="$dataCitation->withLinks()" /></p>
                @endforeach
            </div>
        </section>
    @endif

    @if ($authors->isNotEmpty())
        <section class="article-section article-section-author-details">
            <h3 class="article-section-title" id="authors">{{ __('search.authorDetails') }}</h3>
            <ul class="article-section-author-details-list">
                @foreach ($authors as $contributor)
                    <li><x-author-detail :$contributor /></li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
