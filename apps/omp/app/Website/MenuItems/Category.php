<?php

namespace App\Website\MenuItems;

use Pkp\Core\Extensions\Contracts\HasChoices;
use Pkp\Core\Models\Category as CategoryOfPress;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;
use Pkp\Core\Queries\CategoryList;

/** Leads to one category. The item has its id. */
final readonly class Category implements HasChoices
{
    public function __construct(private CategoryList $categories) {}

    public function name(): string
    {
        return 'NMI_TYPE_CATEGORY';
    }

    public function title(): string
    {
        return __('navigation.navigationMenus.category.generic');
    }

    public function description(): string
    {
        return __('navigation.navigationMenus.category.description');
    }

    public function condition(): ?string
    {
        return null;
    }

    public function isForSite(): bool
    {
        return false;
    }

    public function choices(Press|Site $owner): array
    {
        return $owner instanceof Site ? [] : $this->categories->all($owner)
            ->mapWithKeys(fn (CategoryOfPress $category) => [$category->id => (string) $category->title])->all();
    }

    /** None once the category was deleted. */
    public function url(NavigationMenuItem $item, Press|Site $owner, ?User $reader): ?string
    {
        return $owner instanceof Press ? $owner->categories()->find((int) $item->path)?->setRelation('context', $owner)->url() : null;
    }
}
