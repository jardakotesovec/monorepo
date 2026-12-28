@props(['heading', 'date'])

<x-metadata-blocks.default slug="date-submitted" :$heading :title="__('common.dateSubmitted')">
    <x-date :value="$date" />
</x-metadata-blocks.default>
