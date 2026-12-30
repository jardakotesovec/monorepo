@props(['heading', 'number'])

<x-metadata-blocks.default slug="article-number" :$heading :title="__('submission.articleNumber')">
    {{ $number }}
</x-metadata-blocks.default>
