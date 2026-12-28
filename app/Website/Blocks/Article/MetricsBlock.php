<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;
use App\Queries\ArticleUsage;
use App\Website\Themes;

/** How often it was read. */
final readonly class MetricsBlock implements ArticleBlock
{
    public function __construct(private ArticleUsage $usage, private Themes $themes) {}

    public function key(): string
    {
        return 'metadata-blocks.metrics';
    }

    public function title(): string
    {
        return __('plugins.themes.eidos.metrics');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.metrics';
    }

    public function data(ArticlePage $article): ?array
    {
        if ($article->firstPublished === null || $this->themes->of($article->submission->journal)->option('usage_statistics') === 'none') {
            return null;
        }

        $usage = $this->usage->of($article->submission, $article->firstPublished);

        return $usage->views + $usage->downloads === 0 ? null : [
            'usage' => $usage,
            'since' => $article->firstPublished,
        ];
    }
}
