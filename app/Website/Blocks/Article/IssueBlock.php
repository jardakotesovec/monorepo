<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

/** The issue it is in. */
final readonly class IssueBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.issue';
    }

    public function title(): string
    {
        return __('issue.issue');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.issue';
    }

    public function data(ArticlePage $article): ?array
    {
        return $article->issue === null ? null : ['issue' => $article->issue->setRelation('journal', $article->submission->journal)];
    }
}
