<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** What the article is about. */
final readonly class KeywordsBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.keywords';
    }

    public function title(): string
    {
        return __('common.keywords');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.keywords';
    }

    public function data(ArticlePage $article): ?array
    {
        $keywords = $article->publication->keywords->best() ?? [];

        return $keywords === [] ? null : ['keywords' => array_column($keywords, 'name')];
    }
}
