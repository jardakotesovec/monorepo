<x-metadata-blocks.default slug="crossmark" :$heading :title="__('plugins.generic.crossref.settings.crossmark.label')">
    <button class="crossmark" type="button" data-target="crossmark">
        <img src="https://crossmark-cdn.crossref.org/widget/v2.0/logos/CROSSMARK_Color_horizontal.svg" width="150" alt="Crossmark" loading="lazy">
    </button>
    @once
        <script src="https://crossmark-cdn.crossref.org/widget/v2.0/widget.js" defer></script>
    @endonce
</x-metadata-blocks.default>
