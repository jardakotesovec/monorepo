{{-- When it came out, and its other versions, which the slot has as a list. --}}
@use('Pkp\Core\Localization\Dates')
@props([
    'date',
    'first',
    'context',
    /** Whether the date is that of a later version */
    'isUpdate',
])

<div class="item date_published">
    <div class="sub_item">
        <h2 class="label">{{ __($date->isFuture() ? 'catalog.forthcoming' : 'catalog.published') }}</h2>
        <div class="value">
            @if ($isUpdate)
                <span>{{ __('submission.updatedOn', ['datePublished' => Dates::long($first, $context), 'dateUpdated' => Dates::long($date, $context)]) }}</span>
            @else
                <span>{{ Dates::long($date, $context) }}</span>
            @endif
        </div>
    </div>
    @if (! $slot->isEmpty())
        <div class="sub_item versions">
            <h2 class="label">{{ __('submission.versions') }}</h2>
            <ul class="value">{{ $slot }}</ul>
        </div>
    @endif
</div>
