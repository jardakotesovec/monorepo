<?php

namespace App\Website\Blocks\Article;

use App\Queries\Articles;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Files\PublicFiles;
use Pkp\Core\Queries\WorkPage;

/** The cover of the article, or of the issue it is in. */
final readonly class CoverImageBlock implements WorkBlock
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

    public function data(WorkPage $article): ?array
    {
        $journal = $article->submission->context;
        $cover = $this->files->describe($journal, $article->publication->cover());

        if ($cover !== null) {
            return ['cover' => $cover, 'url' => null];
        }

        $issue = Articles::issueOf($article->publication);
        $cover = $this->files->describe($journal, $issue?->cover());

        return $cover === null ? null : ['cover' => $cover, 'url' => $issue?->setRelation('context', $journal)->url()];
    }
}
