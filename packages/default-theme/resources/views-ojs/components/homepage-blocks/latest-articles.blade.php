<div class="sections latest_articles">
    <h2 class="highlight_first">{{ __('submissions.published.latest') }}</h2>
    <ul class="cmp_article_list articles">
        @foreach ($articles as $article)
            <li><x-article.summary :$article :galleys="$galleys[$article->id]" /></li>
        @endforeach
    </ul>
    <div class="pages"><x-page-links :paginator="$articles" /></div>
</div>
