@props(['heading', 'date'])

<x-metadata-blocks.default slug="date-submitted" :$heading :title="__('common.dateSubmitted')">
    <x-date :value="$date" short />
</x-metadata-blocks.default>
