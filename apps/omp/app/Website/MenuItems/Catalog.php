<?php

namespace App\Website\MenuItems;

use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

final class Catalog implements MenuItemType
{
    /** From version 3, so that the menus of a press stay as they are. */
    public const string NAME = 'NMI_TYPE_CATALOG';

    public function name(): string
    {
        return self::NAME;
    }

    public function title(): string
    {
        return __('navigation.catalog');
    }

    public function description(): string
    {
        return __('manager.navigationMenus.catalog.description');
    }

    public function condition(): ?string
    {
        return null;
    }

    public function isForSite(): bool
    {
        return false;
    }

    public function url(NavigationMenuItem $item, Press|Site $owner, ?User $reader): ?string
    {
        return $owner instanceof Press ? url("$owner->path/catalog") : null;
    }
}
