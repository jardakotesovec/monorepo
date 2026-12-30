<x-layout.basic :$head :title="__('current.noCurrentIssue')" class="page_issue">
    <x-slot:breadcrumbs>
        <x-breadcrumbs :current="__('current.noCurrentIssue')" :parents="[$archiveUrl => __('navigation.archives')]" />
    </x-slot>
    <div class="cmp_notification warning">{{ __('current.noCurrentIssueDesc') }}</div>
</x-layout.basic>
