<?php

namespace App\Website;

use App\Enums\NavigationMenuItemType;
use App\Extensions\Contracts\MenuItemType;
use App\Extensions\Extensions;
use App\Models\Journal;
use App\Models\Site;

/** What the menus of a journal or of the site can link to. */
final readonly class MenuItemTypes
{
    public function __construct(private Extensions $extensions) {}

    /** @return list<NavigationMenuItemType> */
    public function builtIn(Journal|Site $owner): array
    {
        return array_values(array_filter(
            NavigationMenuItemType::cases(),
            fn (NavigationMenuItemType $type) => $owner instanceof Journal || $type->isForSite(),
        ));
    }

    /** @return list<MenuItemType> */
    public function ofPlugins(): array
    {
        return $this->extensions->all(MenuItemType::class);
    }

    public function ofPlugin(string $name): ?MenuItemType
    {
        return array_find($this->ofPlugins(), fn (MenuItemType $type) => $type->name() === $name);
    }
}
