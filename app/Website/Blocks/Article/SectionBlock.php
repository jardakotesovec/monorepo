<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** The section of the journal. */
final readonly class SectionBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.section';
    }

    public function title(): string
    {
        return __('section.section');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.section';
    }

    public function data(ArticlePage $article): ?array
    {
        $section = $article->publication->section;

        return $section === null ? null : ['name' => $section->title];
    }
}
