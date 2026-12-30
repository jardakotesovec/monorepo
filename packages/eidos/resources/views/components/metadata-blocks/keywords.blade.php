@props(['heading', 'keywords'])

<x-metadata-blocks.default slug="keywords" :$heading :title="__('article.subject')">
    {{ implode(__('common.commaListSeparator'), $keywords) }}
</x-metadata-blocks.default>
