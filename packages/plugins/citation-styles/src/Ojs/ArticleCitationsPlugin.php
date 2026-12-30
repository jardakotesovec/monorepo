<?php

namespace CitationStyles\Ojs;

use CitationStyles\CitationStylesPlugin;
use CitationStyles\KindOfWork;

final class ArticleCitationsPlugin extends CitationStylesPlugin
{
    public function register(): void
    {
        $this->app->bind(KindOfWork::class, Article::class);
    }
}
