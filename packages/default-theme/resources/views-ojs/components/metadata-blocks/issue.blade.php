@props(['heading', 'issue'])

<x-metadata-blocks.part :$heading :title="__('issue.issue')"><a class="title" href="{{ $issue->url() }}">{{ $issue->identification() }}</a></x-metadata-blocks.part>
