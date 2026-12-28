<?php

namespace Crossref;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** The button that opens the Crossmark window with what has changed since the article was published. */
final readonly class CrossmarkBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'crossrefplugin::metadata-blocks.crossmark';
    }

    public function title(): string
    {
        return __('plugins.generic.crossref.settings.crossmark.label');
    }

    public function view(): string
    {
        return 'crossref::crossmark';
    }

    /** The window finds the article by the DOI in the head of the page. */
    public function data(ArticlePage $article): ?array
    {
        return $article->doi !== null && Account::of($article->submission->journal)->hasCrossmark ? [] : null;
    }
}
