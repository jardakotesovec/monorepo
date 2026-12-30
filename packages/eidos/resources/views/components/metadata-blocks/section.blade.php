@props(['heading', 'name'])

<x-metadata-blocks.default slug="section" :$heading :title="__('section.section')">
    <x-text :value="$name" />
</x-metadata-blocks.default>
