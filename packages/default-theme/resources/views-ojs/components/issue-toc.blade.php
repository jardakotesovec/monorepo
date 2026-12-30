{{--
An issue with its table of contents. App\Website\IssuePresenter loads the props:

    <x-issue-toc :heading-start="2" :data="$contents" />
--}}
@props([
    /** @var array{issue: App\Models\Issue, sections: iterable, cover: ?array, issueGalleys: list<App\Website\GalleyLink>, articleGalleys: array} */
    'data',
    /** Level of the headings of sections. Articles are below it */
    'headingStart' => 2,
])

@php
    ['issue' => $issue, 'sections' => $sections, 'cover' => $cover, 'issueGalleys' => $issueGalleys, 'articleGalleys' => $articleGalleys] = $data;
    $heading = "h$headingStart";
@endphp

<div {{ $attributes->class('obj_issue_toc') }}>
    @unless ($issue->published)
        <div class="cmp_notification warning">{{ __('editor.issues.preview') }}</div>
    @endunless

    <div class="heading">
        @if ($cover)
            <div class="cover"><img src="{{ $cover['url'] }}" alt="{{ $cover['altText'] ?: __('issue.viewIssueIdentification', ['identification' => $issue->identification()]) }}"></div>
        @endif
        @if (! $issue->description->isEmpty())
            <div class="description"><x-html :value="$issue->description" /></div>
        @endif
        <x-slot-for name="issue.header" :$issue />
        @if ($issue->doi)
            <div class="pub_id doi">
                <span class="type">
                    DOI:
                </span>
                <span class="id"><a href="{{ $issue->doi->url() }}">{{ $issue->doi->url() }}</a></span>
            </div>
        @endif
        @if ($issue->date_published)
            <div class="published">
                <span class="label">
                    {{ __('submissions.published') }}:
                </span>
                <span class="value">
                    <x-date :value="$issue->date_published" short />
                </span>
            </div>
        @endif
    </div>

    @if ($issueGalleys !== [])
        <div class="galleys">
            <{{ $heading }} id="issueTocGalleyLabel">{{ __('issue.fullIssue') }}</{{ $heading }}>
            <ul class="galleys_links">
                @foreach ($issueGalleys as $galley)
                    <li><x-galley-link :$galley aria-labelledby="issueTocGalleyLabel" /></li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="sections">
        @foreach ($sections as $section)
            <div class="section">
                @unless ($section->section->hide_title)
                    <{{ $heading }}><x-text :value="$section->section->title" /></{{ $heading }}>
                @endunless
                <ul class="cmp_article_list articles">
                    @foreach ($section->articles as $article)
                        <li>
                            <x-article.summary
                                :$article
                                :heading="'h'.($headingStart + 1)"
                                :galleys="$articleGalleys[$article->id] ?? []"
                                :show-authors="$section->showsAuthorsOf($article)"
                            />
                        </li>
                    @endforeach
                </ul>
            </div>
        @endforeach
    </div>
</div>
