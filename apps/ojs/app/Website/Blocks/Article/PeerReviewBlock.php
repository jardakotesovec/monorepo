<?php

namespace App\Website\Blocks\Article;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\PublicReviews;
use Pkp\Core\Queries\WorkPage;

/** What the reviewers advised, if the journal makes its reviews public or the editors did so with one of them. */
final readonly class PeerReviewBlock implements WorkBlock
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

    public function data(WorkPage $article): ?array
    {
        return $this->reviews->areShown($article)
            ? ['record' => $this->reviews->of($article), 'url' => $article->publication->url().'?section=peer-review']
            : null;
    }
}
