{{--
A preprint in a list: home page, archive, section, category, search.

The query needs App\Queries\Preprints::summary().
--}}
@use('Pkp\Core\Localization\Dates')
@inject('files', 'Pkp\Core\Files\PublicFiles')
@props([
    /** @var Pkp\Core\Models\Publication */
    'preprint',
    /** Level of the title, e.g. "h3" */
    'heading' => 'h2',
    'showGalleys' => true,
])
@php
    $submission = $preprint->submission;
    $context = $submission->context;
    $cover = $files->describe($context, $preprint->cover());
    $id = "preprint-$submission->id";
@endphp

<div class="obj_preprint_summary">
    @if ($cover)
        <div class="cover"><a href="{{ $preprint->url() }}" class="file"><img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] ?: Pkp\Core\Support\Html::text($preprint->fullTitle()) }}"></a></div>
    @endif

    <{{ $heading }} class="title">
        <a id="{{ $id }}" href="{{ $preprint->url() }}">
            <x-title :value="$preprint->mainTitle()" :locale="$preprint->title->bestLocale()" />
            @if (! $preprint->subtitle->isEmpty())
                <span class="subtitle"><x-title :value="$preprint->subtitle" /></span>
            @endif
        </a>
    </{{ $heading }}>

    <div class="meta">
        <div class="authors">{{ $preprint->authorNames() }}</div>
        @if ($preprint->doi)
            <div class="doi">
                {{ __('semicolon', ['label' => __('doi.readerDisplayName')]) }}
                <span class="value"><a href="{{ $preprint->doi->url() }}">{{ $preprint->doi->url() }}</a></span>
            </div>
        @endif
        @if ($keywords = $preprint->keywords->best())
            <div class="keywords">
                <ul class="keyword_links">
                    @foreach (array_column($keywords, 'name') as $keyword)
                        <li>{{ $keyword }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
        <div class="details">
            {{ __('publication.galley.downloads', ['downloads' => (int) $submission->downloads]) }}
            <span class="details_divider">-</span>
            {{ __('submission.dates', [
                'submitted' => $submission->date_submitted ? Dates::short($submission->date_submitted, $context) : '',
                'published' => Dates::short($preprint->date_published, $context),
            ]) }}
            @if ($submission->versions_count > 1)
                <span class="details_divider">-</span>
                {{ __('submission.numberOfVersions', ['numberOfVersions' => $submission->versions_count]) }}
            @endif
        </div>
    </div>

    @if ($showGalleys)
        <ul class="galleys_links">
            @foreach ($preprint->galleys->filter->isListed() as $galley)
                <li><x-galley-link :$galley id="{{ $id }}-galley-{{ $galley->id }}" aria-labelledby="{{ $id }}-galley-{{ $galley->id }} {{ $id }}" /></li>
            @endforeach
        </ul>
    @endif
    <x-slot-for name="work.summary" :publication="$preprint" />
</div>
