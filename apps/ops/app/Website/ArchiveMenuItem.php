<?php

namespace App\Website;

use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Models\Context as Server;
use Pkp\Core\Models\NavigationMenuItem;
use Pkp\Core\Models\Site;
use Pkp\Core\Models\User;

/** The list of all preprints. */
final class ArchiveMenuItem implements MenuItemType
{
    /** From version 3, so that the menus of a server stay as they are. */
    public const string NAME = 'NMI_TYPE_ARCHIVES';

    public function name(): string
    {
        return self::NAME;
    }

    public function title(): string
    {
        return __('navigation.archives');
    }

    public function description(): string
    {
        return __('manager.navigationMenus.archives.description');
    }

    public function condition(): ?string
    {
        return null;
    }

    public function isForSite(): bool
    {
        return false;
    }

    public function url(NavigationMenuItem $item, Server|Site $owner, ?User $reader): ?string
    {
        return $owner instanceof Server ? url("$owner->path/preprints") : null;
    }
}
