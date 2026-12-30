<?php

namespace App\Website\MenuItems;

use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Models\Context as Press;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

final class NewReleases implements MenuItemType
{
    public function name(): string
    {
        return 'NMI_TYPE_NEW_RELEASE';
    }

    public function title(): string
    {
        return __('navigation.navigationMenus.newRelease');
    }

    public function description(): string
    {
        return __('navigation.navigationMenus.newRelease.description');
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
        return $owner instanceof Press ? url("$owner->path/catalog/newReleases") : null;
    }
}
