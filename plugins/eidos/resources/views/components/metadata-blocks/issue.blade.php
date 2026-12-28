@props(['heading', 'issue'])

<x-metadata-blocks.default slug="issue" :$heading :title="__('issue.issue')">
    <x-arrow-link :href="$issue->url()">{{ $issue->identification() }}</x-arrow-link>
    @if ($issue->doi)
        <a class="link metadata-issue-doi" href="{{ $issue->doi->url() }}">{{ $issue->doi->url() }}</a>
    @endif
</x-metadata-blocks.default>
