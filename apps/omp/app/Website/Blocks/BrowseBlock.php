<?php

namespace App\Website\Blocks;

use App\Website\SeriesLink;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Pkp\Core\Extensions\Contracts\SidebarBlock;
use Pkp\Core\Models\Category;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\Section as Series;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\CategoryList;

/**
 * The ways through the catalog: new releases, categories and series, as far as the press wants them. The block of the core,
 * which has only categories, has the same key, so this one takes its place.
 */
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

    public function data(Press|Site $owner, ?User $reader): ?array
    {
        if ($owner instanceof Site) {
            return null;
        }

        $lists = $owner->getAttribute('browse_lists');
        $data = [
            'newReleasesUrl' => in_array('newReleases', $lists, true) ? url("$owner->path/catalog/newReleases") : null,
            'categories' => in_array('categories', $lists, true) ? $this->withThoseBelow($this->categories->all($owner)->toBase()->groupBy('parent_id'), '') : [],
            'series' => in_array('series', $lists, true) ? $this->series($owner) : [],
        ];

        return array_filter($data) === [] ? null : [...$data, 'currentUrl' => url($this->request->path())];
    }

    /** @return list<SeriesLink> also those without a book */
    private function series(Press $press): array
    {
        return $press->sections()->active()->orderBy('seq')->orderBy('series_id')->get()->toBase()
            ->map(fn (Series $series) => SeriesLink::to($press, $series))->all();
    }

    /**
     * Each with those below it behind it.
     *
     * @param  Collection<array-key, Collection<int, Category>>  $byParent
     * @return list<Category>
     */
    private function withThoseBelow(Collection $byParent, int|string $parent): array
    {
        return $byParent->pull($parent, collect())
            ->flatMap(fn (Category $category) => [$category, ...$this->withThoseBelow($byParent, $category->id)])
            ->values()->all();
    }
}
