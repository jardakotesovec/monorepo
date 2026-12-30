<?php

namespace App\Website\Blocks\Homepage;

use Pkp\Core\Extensions\Contracts\HomepageBlock;
use Pkp\Core\Models\Context as Journal;
use Pkp\Core\Models\Site;
use Pkp\Core\Queries\CategoryList;

/** The main categories: with their descriptions, or only their names if there are many. */
final readonly class CategoriesBlock implements HomepageBlock
{
    private const int WITH_DESCRIPTION = 9;

    public function __construct(private CategoryList $categories) {}

    public function key(): string
    {
        return 'homepage-blocks.categories';
    }

    public function title(): string
    {
        return __('submissions.browseByCategory');
    }

    public function view(): string
    {
        return 'components.homepage-blocks.categories';
    }

    public function isFor(Journal|Site $owner): bool
    {
        return $owner instanceof Journal;
    }

    public function data(Journal|Site $owner): ?array
    {
        $categories = $this->categories->main($owner);

        return $categories->isEmpty() ? null : [
            'categories' => $categories,
            'withDescription' => $categories->count() <= self::WITH_DESCRIPTION,
            'browseUrl' => url("$owner->path/issue/archive"),
        ];
    }
}
