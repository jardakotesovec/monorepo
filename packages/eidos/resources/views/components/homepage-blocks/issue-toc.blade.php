<x-homepage-block name="issue-toc">
    <h2 class="sr-only">{{ __('journal.currentIssue') }}</h2>
    <x-issue-toc :data="compact('issue', 'sections', 'cover', 'issueGalleys', 'articleGalleys', 'articleCovers')" :heading-start="3" />
    <x-arrow-link class="homepage-block-issue-toc-all" :href="$archiveUrl">{{ __('journal.viewAllIssues') }}</x-arrow-link>
</x-homepage-block>
