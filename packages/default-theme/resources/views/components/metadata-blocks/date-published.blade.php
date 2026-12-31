@use('Pkp\Core\Localization\Dates')
@use('Pkp\Core\Support\CurrentContext')
@props([
    'heading',
    'date',
    /** Of the first version */
    'first',
    'isUpdate',
])

<x-metadata-blocks.part :$heading :title="__('submissions.published')">
    @if (! $isUpdate)
        <span><x-date :value="$date" short /></span>
    @else
        <span>{{ __('submission.updatedOn', [
            'datePublished' => Dates::short($first, app(CurrentContext::class)->get()),
            'dateUpdated' => Dates::short($date, app(CurrentContext::class)->get()),
        ]) }}</span>
    @endif
</x-metadata-blocks.part>
