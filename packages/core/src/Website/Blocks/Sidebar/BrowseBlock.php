<?php

namespace Pkp\Core\Website\Blocks\Sidebar;

use Illuminate\Http\Request;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\CategoryList;

/** The categories of the context with those below them. */
final readonly class BrowseBlock implements SidebarBlock
{
    public function __construct(private CategoryList $categories, private Request $request) {}

    public function key(): string
    {
        return 'browseblockplugin';
    }

    public function title(): string
    {
        return __('plugins.block.browse.displayName');
    }

    public function view(): string
    {
        return 'components.sidebar.browse';
    }

    public function data(Context|Site $owner, ?User $reader): ?array
    {
        if ($owner instanceof Site) {
            return null;
        }

        $categories = $this->categories->all($owner);
        $byParent = $categories->groupBy(fn (Category $category) => $category->parent_id ?? 0);

        return $categories->isEmpty() ? null : [
            'categories' => $byParent,
            'current' => $this->request->routeIs('catalog.category') ? $this->request->route('path') : null,
        ];
    }
}
