@use('App\Localization\Dates')
<x-layout :$head class="page-container page-article">
    @if ($isPreview)
        <x-notice role="status">
            <div><x-html :value="$workflowUrl === null ? __('plugins.themes.eidos.article.preview') : __('submission.viewingPreview', ['url' => $workflowUrl])" /></div>
        </x-notice>
    @elseif ($article->isOutdated())
        <x-notice>
            <div>
                <x-html :value="__('submission.outdatedVersion', [
                    'datePublished' => Dates::long($publication->date_published, $journal),
                    'urlRecentVersion' => $article->submission->currentPublication->url(),
                ])" />
            </div>
        </x-notice>
    @endif

    <article class="page-article-main">
        <x-article.header :$publication :$title :details="$authorsWithDetails->isNotEmpty()" />
        <x-article.sidebar :$article :$galleys :$jatsUrl :$shareLinks :blocks="$sidebar" />

        @if ($highlighted !== [])
            <div class="article-highlighted-metadata">
                <div class="metadata-blocks-table">
                    @foreach ($highlighted as $block)
                        @include($block->view, [...$block->data, 'heading' => 'h2'])
                    @endforeach
                </div>
            </div>
        @endif

        <x-article.tabs :$tabs :active="$activeTab" :url="$publication->url()" :counts="['comments' => $commentCount]">
            <x-slot:article>
                <x-article.tab-article :$article :authors="$authorsWithDetails" />
            </x-slot>
            @if ($reviews)
                <x-slot:peer-review>
                    <x-article.tab-peer-review :record="$reviews" :by-reviewer="$reviewsByReviewer" :url="$publication->url()" />
                </x-slot>
            @endif
            @if ($comments)
                <x-slot:comments>
                    <x-article.tab-comments :$comments :$article :can-comment="$canComment" />
                </x-slot>
            @endif
            <x-slot:metrics>
                <x-article.tab-metrics :$usage />
            </x-slot>
            <x-slot:metadata>
                <div class="metadata-blocks-table">
                    @foreach ($metadata as $block)
                        @include($block->view, [...$block->data, 'heading' => 'h3'])
                    @endforeach
                </div>
            </x-slot>
        </x-article.tabs>
    </article>

    <x-slot-for name="article.footer" :$article />
</x-layout>
