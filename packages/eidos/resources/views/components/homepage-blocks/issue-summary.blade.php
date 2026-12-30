<x-homepage-block name="issue-summary">
    <x-issue-summary :$issue :$cover heading="h2">
        <a class="button button-highlight" href="{{ $issue->url() }}">
            <span class="issue-summary-action">{{ __('manager.homepageBlocks.issueSmmary.viewLatest') }}</span>
        </a>
        <a class="button" href="{{ $archiveUrl }}">
            <span class="issue-summary-action">{{ __('journal.viewAllIssues') }}</span>
        </a>
    </x-issue-summary>
</x-homepage-block>
