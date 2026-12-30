@props(['heading', 'record', 'url'])

<x-metadata-blocks.default slug="peer-review" :$heading :title="__('manager.reviewerRecommendations')">
    <ul>
        @foreach ($record->recommendations() as ['type' => $type, 'count' => $count])
            <li>{{ __('semicolon', ['label' => $type->label()]) }} {{ $count }}</li>
        @endforeach
    </ul>
</x-metadata-blocks.default>
