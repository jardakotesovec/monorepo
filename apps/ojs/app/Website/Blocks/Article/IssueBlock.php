<?php

namespace App\Website\Blocks\Article;

use App\Queries\Articles;
use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** The issue it is in. */
final readonly class IssueBlock implements WorkBlock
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

    public function data(WorkPage $article): ?array
    {
        $issue = Articles::issueOf($article->publication);

        return $issue === null ? null : ['issue' => $issue->setRelation('context', $article->submission->context)];
    }
}
