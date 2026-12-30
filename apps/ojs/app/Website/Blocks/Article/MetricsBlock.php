<?php

namespace App\Website\Blocks\Article;

use App\Queries\ArticleUsage;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;
use Pkp\Core\Website\Themes;

/** How often it was read. */
final readonly class MetricsBlock implements WorkBlock
{
    public function __construct(private ArticleUsage $usage, private Themes $themes) {}

    public function key(): string
    {
        return 'metadata-blocks.metrics';
    }

    public function title(): string
    {
        return __('submission.metrics');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.metrics';
    }

    public function data(WorkPage $article): ?array
    {
        if ($article->firstPublished === null || ! $this->themes->of($article->submission->context)->contents()->showsUsage) {
            return null;
        }

        $usage = $this->usage->of($article->submission, $article->firstPublished);

        return $usage->views + $usage->downloads === 0 ? null : [
            'usage' => $usage,
            'since' => $article->firstPublished,
        ];
    }
}
