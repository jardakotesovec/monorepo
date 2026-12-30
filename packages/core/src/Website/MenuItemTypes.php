<?php

namespace Pkp\Core\Website;

use Pkp\Core\Enums\NavigationMenuItemType;
use Pkp\Core\Extensions\Contracts\HasChoices;
use Pkp\Core\Extensions\Contracts\MenuItemType;
use Pkp\Core\Extensions\Extensions;
use Pkp\Core\Models\Context;
use Pkp\Core\Models\Site;

/** What the menus of a context or of the site can link to. */
final readonly class MenuItemTypes
{
    public function __construct(private Extensions $extensions) {}

    /** @return list<NavigationMenuItemType> */
    public function builtIn(Context|Site $owner): array
    {
        return array_values(array_filter(
            NavigationMenuItemType::cases(),
            fn (NavigationMenuItemType $type) => $owner instanceof Context || $type->isForSite(),
        ));
    }

    /** @return list<MenuItemType> those of the application and of plugins */
    public function added(Context|Site $owner): array
    {
        return array_values(array_filter(
            $this->extensions->all(MenuItemType::class),
            fn (MenuItemType $type) => ($owner instanceof Context || $type->isForSite()) && ! ($type instanceof HasChoices && $type->choices($owner) === []),
        ));
    }

    public function named(string $name): ?MenuItemType
    {
        return array_find($this->extensions->all(MenuItemType::class), fn (MenuItemType $type) => $type->name() === $name);
    }
}
