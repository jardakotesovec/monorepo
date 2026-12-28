<?php

namespace App\Extensions\Contracts;

use App\Queries\ArticlePage;

/** Something about an article, highlighted above its text or in the column next to it. */
interface ArticleBlock extends Block
{
    /** @return array<string, mixed>|null the variables of the view, or null if there is nothing to show */
    public function data(ArticlePage $article): ?array;
}
