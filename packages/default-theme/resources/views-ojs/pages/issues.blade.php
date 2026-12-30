@php($title = $issues->currentPage() > 1 ? __('archive.archivesPageNumber', ['pageNumber' => $issues->currentPage()]) : __('archive.archives'))
<x-layout.basic :$head :$title class="page_issue_archive">
    @if ($issues->isEmpty())
        <p>{{ __('current.noCurrentIssueDesc') }}</p>
    @else
        <ul class="issues_archive">
            @foreach ($issues as $issue)
                <li><x-issue-summary :$issue :cover="$covers[$issue->id]" /></li>
            @endforeach
        </ul>
        <x-pagination :paginator="$issues" :$url />
    @endif
</x-layout.basic>
