@php($description = $theme->text('latest_articles_description', ['url' => e($browseUrl)]))
<x-homepage-block name="latest-articles">
    <div class="homepage-block-latest-articles-header">
        <h2 class="homepage-block-latest-articles-title">{{ $theme->text('latest_articles_title') }}</h2>
        @if ($description !== '')
            <div class="homepage-block-latest-articles-desc"><x-html :value="$description" /></div>
        @endif
    </div>
    <ul class="homepage-block-latest-articles-list">
        @foreach ($articles as $article)
            <li class="homepage-block-latest-articles-list-item">
                <x-article-summary
                    :$article
                    heading="h3"
                    :galleys="$galleys[$article->id]"
                    :above="$showJournal ? $article->submission->journal->name : $article->section?->label()"
                />
            </li>
        @endforeach
    </ul>
</x-homepage-block>
