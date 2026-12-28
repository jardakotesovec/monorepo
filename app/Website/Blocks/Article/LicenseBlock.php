<?php

namespace App\Website\Blocks\Article;

use App\Extensions\Contracts\ArticleBlock;
use App\Queries\ArticlePage;
use App\Website\License;

/** What others may do with the article. */
final readonly class LicenseBlock implements ArticleBlock
{
    public function key(): string
    {
        return 'metadata-blocks.license';
    }

    public function title(): string
    {
        return __('submission.license');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.license';
    }

    public function data(ArticlePage $article): ?array
    {
        $publication = $article->publication;
        $holder = (string) $publication->copyright_holder;
        $terms = $article->submission->journal->license_terms;

        return blank($publication->license_url) && $terms->isEmpty() ? null : [
            'license' => filled($publication->license_url) ? new License($publication->license_url) : null,
            'copyright' => $holder === '' ? null : __('submission.copyrightStatement', ['copyrightHolder' => $holder, 'copyrightYear' => $publication->copyright_year]),
            'terms' => $terms,
        ];
    }
}
