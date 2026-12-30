@props(['heading', 'pages'])

<x-metadata-blocks.default slug="pages" :$heading :title="__('editor.issues.pages')">
    <bdi dir="ltr">{{ $pages }}</bdi>
</x-metadata-blocks.default>
