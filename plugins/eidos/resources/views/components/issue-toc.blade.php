{{--
An issue with its table of contents. App\Website\IssuePresenter loads the props:

    <x-issue-toc :heading-start="1" :data="$contents" />
--}}
@props([
    /** @var array{issue: App\Models\Issue, sections: iterable, cover: ?array, issueGalleys: list<App\Website\GalleyLink>, articleGalleys: array, articleCovers: array} */
    'data',
    /** Level of the heading with the issue. Sections and articles are below it */
    'headingStart' => 1,
])

@php
    ['issue' => $issue, 'sections' => $sections, 'cover' => $cover, 'issueGalleys' => $issueGalleys, 'articleGalleys' => $articleGalleys, 'articleCovers' => $articleCovers] = $data;
    $issueHeading = "h$headingStart";
    $sectionHeading = 'h'.($headingStart + 1);
@endphp

<div {{ $attributes->class(['issue-toc', 'issue-toc-with-cover' => $cover]) }}>
    <div class="issue-toc-wrapper">
        @if ($cover)
            <div class="issue-toc-cover">
                <img class="issue-toc-cover-image" src="{{ $cover['url'] }}" alt="{{ $cover['altText'] }}">
            </div>
        @endif
        <div class="issue-toc-header">
            <div class="issue-toc-header-top">
                <{{ $issueHeading }} class="issue-toc-identification">
                    <x-issue-identification :$issue prefix="issue-toc" />
                </{{ $issueHeading }}>
                @if ($issueGalleys !== [])
                    <div class="issue-toc-galleys">
                        @foreach ($issueGalleys as $galley)
                            <x-galley-link :$galley :of="e($issue->identification())" class="issue-galley" />
                        @endforeach
                    </div>
                @endif
            </div>
            @if ($issue->doi)
                <div class="issue-toc-metadata issue-metadata-doi">
                    <strong>{{ __('semicolon', ['label' => __('metadata.property.displayName.doi')]) }}</strong>
                    <a class="link" href="{{ $issue->doi->url() }}">{{ $issue->doi->url() }}</a>
                </div>
            @endif
            @if ($issue->date_published)
                <div class="issue-toc-metadata issue-toc-metadata-published">
                    <strong>{{ __('semicolon', ['label' => __('submissions.published')]) }}</strong>
                    <x-date :value="$issue->date_published" />
                </div>
            @endif
            @if (! $issue->description->isEmpty())
                <x-reveal :lines="15" class="issue-toc-description">
                    <div class="html-text"><x-html :value="$issue->description" /></div>
                </x-reveal>
            @endif
            <x-slot-for name="issue.header" :$issue />
        </div>

        <ul class="issue-toc-sections">
            @foreach ($sections as $section)
                <li class="issue-toc-section">
                    @if (! $section->section->hide_title)
                        <{{ $sectionHeading }} class="issue-toc-section-name"><x-text :value="$section->section->title" /></{{ $sectionHeading }}>
                    @endif
                    <ul class="issue-toc-articles">
                        @foreach ($section->articles as $article)
                            <li class="issue-toc-article">
                                <x-article-summary
                                    :$article
                                    :heading="'h'.($headingStart + ($section->section->hide_title ? 1 : 2))"
                                    :cover="$articleCovers[$article->id] ?? null"
                                    :galleys="$articleGalleys[$article->id] ?? []"
                                    :show-authors="$section->showsAuthorsOf($article)"
                                />
                            </li>
                        @endforeach
                    </ul>
                </li>
            @endforeach
        </ul>
    </div>
</div>
