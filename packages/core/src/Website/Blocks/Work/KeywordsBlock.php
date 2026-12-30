<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** What the article is about. */
final readonly class KeywordsBlock implements WorkBlock
{
    public function key(): string
    {
        return 'metadata-blocks.keywords';
    }

    public function title(): string
    {
        return __('common.keywords');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.keywords';
    }

    public function data(WorkPage $page): ?array
    {
        $keywords = $page->publication->keywords->best() ?? [];

        return $keywords === [] ? null : ['keywords' => array_column($keywords, 'name')];
    }
}
