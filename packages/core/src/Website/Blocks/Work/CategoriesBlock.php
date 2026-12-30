<?php

namespace Pkp\Core\Website\Blocks\Work;

use Pkp\Core\Extensions\Contracts\WorkBlock;
use Pkp\Core\Queries\WorkPage;

/** The categories of the journal that the article is in. */
final readonly class CategoriesBlock implements WorkBlock
{
    public function key(): string
    {
        return 'metadata-blocks.categories';
    }

    public function title(): string
    {
        return __('category.category');
    }

    public function view(): string
    {
        return 'components.metadata-blocks.categories';
    }

    public function data(WorkPage $page): ?array
    {
        $categories = $page->publication->categories;

        return $categories->isEmpty() ? null : ['categories' => $categories];
    }
}
