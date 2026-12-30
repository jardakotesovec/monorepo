@php($title = $preprints->currentPage() > 1 ? __('archive.archivesPageNumber', ['pageNumber' => $preprints->currentPage()]) : $title)
<x-layout.basic :$head :$title class="page_issue_archive">
    <x-archive-header :$context />
    @if ($preprints->isEmpty())
        <p>{{ __('archive.noSubmissions') }}</p>
    @else
        <ul class="cmp_preprint_list preprints">
            @foreach ($preprints as $preprint)
                <li><x-preprint-summary :$preprint /></li>
            @endforeach
        </ul>
        <x-pagination :paginator="$preprints" :$url />
    @endif
</x-layout.basic>
