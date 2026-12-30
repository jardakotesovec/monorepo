@php($layout = $theme->option('issue_archives'))
<x-layout :$head @class(['page-container', 'page-issues', 'page-issues-'.$layout, 'page-container-sm' => $layout !== 'covers'])>
    <div class="page-issues-header">
        <h1 class="page-issues-title">{{ __('archive.archives') }}</h1>
        @if ($issues->isNotEmpty())
            <div class="page-issues-showing">
                <x-html :value="__('plugins.themes.eidos.issues.showing', [
                    'start' => $issues->firstItem(), 'end' => $issues->lastItem(), 'total' => $issues->total(), 'context' => e($journalName),
                ])" />
            </div>
        @endif
    </div>

    @if ($issues->isEmpty())
        <x-notice>{{ __('current.noCurrentIssueDesc') }}</x-notice>
    @else
        <ul class="page-issues-items">
            @foreach ($issues as $issue)
                <li>
                    <x-issue-summary :$issue :cover="$covers[$issue->id]" :href="$issue->url()" class="page-issues-item">
                        <div aria-hidden="true">
                            <x-arrow-link :href="$issue->url()" tabindex="-1">{{ __('issue.viewIssue') }}</x-arrow-link>
                        </div>
                    </x-issue-summary>
                </li>
            @endforeach
        </ul>
        <x-pagination :paginator="$issues" :$url />
    @endif
</x-layout>
