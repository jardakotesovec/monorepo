{{-- Above a version that readers should not mistake for the present one. --}}
@use('Pkp\Core\Localization\Dates')
@props([
    /** @var Pkp\Core\Queries\WorkPage */
    'book',
    /** Of the current version */
    'url',
    /** Of the workflow, for those who work on the book */
    'workflowUrl',
])
@php($publication = $book->publication)

@if (! $publication->isPublished())
    <div class="cmp_notification notice"><x-html :value="$workflowUrl === null ? __('plugins.themes.default.preview') : __('submission.viewingPreview', ['url' => $workflowUrl])" /></div>
@elseif ($book->isOutdated())
    <div class="cmp_notification notice">
        <x-html :value="__('submission.outdatedVersion', ['datePublished' => Dates::short($publication->date_published, $book->submission->context), 'urlRecentVersion' => $url])" />
    </div>
@endif
