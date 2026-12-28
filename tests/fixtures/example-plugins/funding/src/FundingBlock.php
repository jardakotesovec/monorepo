<?php

namespace Funding;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;

final readonly class FundingBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'funding::grants';
    }

    public function title(): string
    {
        return __('plugins.funding.title');
    }

    public function view(): string
    {
        return 'funding::grants';
    }

    public function data(ArticlePage $article): ?array
    {
        $role = $article->publication->getAttribute('funder_role')->best();
        $grants = Grant::of($article->submission)->orderBy('grant_id')->get();

        return blank($role) && $grants->isEmpty() ? null : ['role' => $role, 'grants' => $grants];
    }
}
