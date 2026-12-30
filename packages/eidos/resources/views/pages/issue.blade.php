<x-layout :$head class="page-container page-issue">
    @if ($isPreview)
        <x-notice class="page-notice" role="status">{{ __('plugins.themes.eidos.issue.preview') }}</x-notice>
    @endif
    <x-issue-toc :data="$contents" :heading-start="1" />
</x-layout>
