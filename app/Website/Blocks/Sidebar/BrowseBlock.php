<?php

namespace App\Website\Blocks\Sidebar;

use App\Extensions\Contracts\SidebarBlock;
use App\Models\Category;
use App\Models\Journal;
use App\Models\Site;
use App\Models\User;
use App\Queries\CategoryList;
use Illuminate\Http\Request;

/** The categories of the journal with those below them. */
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

    public function data(Journal|Site $owner, ?User $reader): ?array
    {
        if ($owner instanceof Site) {
            return null;
        }

        $categories = $this->categories->all($owner);
        $byParent = $categories->groupBy(fn (Category $category) => $category->parent_id ?? 0);

        return $categories->isEmpty() ? null : [
            'categories' => $byParent,
            'current' => $this->request->is("$owner->path/catalog/category/*") ? $this->request->segment(4) : null,
        ];
    }
}
