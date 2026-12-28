<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;
use App\Queries\PublicReviews;

/** What the reviewers advised, if the journal makes its reviews public or the editors did so with one of them. */
final readonly class PeerReviewBlock implements ArticleBlock
{
    public function __construct(private PublicReviews $reviews) {}

    public function key(): string
    {
        return 'metadata-blocks.peer-review';
    }

    public function title(): string
    {
        return __('submission.peerReview');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.peer-review';
    }

    public function data(ArticlePage $article): ?array
    {
        return $this->reviews->areShown($article)
            ? ['record' => $this->reviews->of($article), 'url' => $article->publication->url().'?section=peer-review']
            : null;
    }
}
