@props(['heading', 'statement'])

<x-metadata-blocks.default slug="funding-statement" :$heading :title="__('submission.fundingStatement')">
    <div class="html-text"><x-html :value="$statement" /></div>
</x-metadata-blocks.default>
