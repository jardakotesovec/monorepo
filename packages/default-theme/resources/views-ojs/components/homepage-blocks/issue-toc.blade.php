@push('skip-links')
    <a href="#homepageIssue">{{ __('navigation.skip.issue') }}</a>
@endpush
<section class="current_issue">
    <a id="homepageIssue"></a>
    <h2>{{ __('journal.currentIssue') }}</h2>
    <div class="current_issue_title">{{ $issue->identification() }}</div>
    <x-issue-toc :data="compact('issue', 'sections', 'cover', 'issueGalleys', 'articleGalleys')" :heading-start="3" />
    <a href="{{ $archiveUrl }}" class="read_more">{{ __('journal.viewAllIssues') }}</a>
</section>
