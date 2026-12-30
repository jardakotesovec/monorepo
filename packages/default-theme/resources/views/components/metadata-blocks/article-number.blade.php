@props(['heading', 'number'])

<x-metadata-blocks.part :$heading :title="__('submission.articleNumber')">{{ $number }}</x-metadata-blocks.part>
