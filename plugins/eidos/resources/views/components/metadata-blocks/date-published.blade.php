@props(['heading', 'date', 'isPosted'])

<x-metadata-blocks.default slug="date-published" :$heading :title="$isPosted ? __('announcement.posted') : __('submissions.published')">
    <x-date :value="$date" />
</x-metadata-blocks.default>
