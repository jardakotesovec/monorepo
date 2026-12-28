<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Files\PublicFiles;
use App\Queries\ArticlePage;

/** The cover of the article, or of the issue it is in. */
final readonly class CoverImageBlock implements ArticleBlock
{
    public function __construct(private PublicFiles $files) {}

    public function key(): string
    {
        return 'metadata-blocks.cover-image';
    }

    public function title(): string
    {
        return __('category.coverImage');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.cover-image';
    }

    public function data(ArticlePage $article): ?array
    {
        $journal = $article->submission->journal;
        $cover = $this->files->describe($journal, $article->publication->cover());

        if ($cover !== null) {
            return ['cover' => $cover, 'url' => null];
        }

        $cover = $this->files->describe($journal, $article->issue?->cover());

        return $cover === null ? null : ['cover' => $cover, 'url' => $article->issue?->setRelation('journal', $journal)->url()];
    }
}
