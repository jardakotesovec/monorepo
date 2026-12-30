@props(['heading', 'statement'])

<x-metadata-blocks.default slug="data-availability" :$heading :title="__('submission.dataAvailability')">
    <div class="html-text"><x-html :value="$statement" /></div>
</x-metadata-blocks.default>
