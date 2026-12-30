@use('Illuminate\Support\Number')
@props(['heading', 'usage', 'since'])

<x-metadata-blocks.default slug="metrics" :$heading :title="__('submission.metrics')">
    {{ __('semicolon', ['label' => __('submission.downloads')]) }} {{ Number::format($usage->downloads) }}
</x-metadata-blocks.default>
